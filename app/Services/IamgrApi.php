<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Cliente da API IAMGR (../api): GET /roads e GET /roads/{road_ref}.
 */
class IamgrApi
{
    // nomes em português das classes que a API devolve
    public const CONDICOES = [
        'good' => 'Bom',
        'fair' => 'Razoável',
        'poor' => 'Mau',
        'unknown' => 'Desconhecido',
    ];

    public const TRAFEGO = [
        'stopped' => 'Parado',
        'stop_and_go' => 'Pára-arranca',
        'slow' => 'Lento',
        'urban_flow' => 'Fluxo urbano',
        'road_flow' => 'Fluxo de estrada',
        'highway_flow' => 'Fluxo de autoestrada',
        'unknown' => 'Desconhecido',
    ];

    // cores (Bootstrap) de cada classe, para os gráficos e o mapa
    public const CORES_CONDICAO = [
        'good' => '#198754',
        'fair' => '#ffc107',
        'poor' => '#dc3545',
        'unknown' => '#adb5bd',
    ];

    public const CORES_TRAFEGO = [
        'stopped' => '#dc3545',
        'stop_and_go' => '#fd7e14',
        'slow' => '#ffc107',
        'urban_flow' => '#0dcaf0',
        'road_flow' => '#0d6efd',
        'highway_flow' => '#198754',
        'unknown' => '#adb5bd',
    ];

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.iamgr.url'))->timeout(30)->acceptJson();
    }

    /** Estradas com pelo menos um segmento classificado, das mais percorridas para as menos. */
    public function roads(): array
    {
        $resposta = $this->http()->get('/roads');

        return $resposta->successful() ? $resposta->json() : [];
    }

    /**
     * O perfil da estrada com os segmentos e TODAS as sessões: a API só devolve 100 sessões por pedido,
     * por isso pede as páginas seguintes até ter todas. Com $comSessoes = false faz um só pedido (para o perfil e os
     * segmentos), muito mais rápido. Devolve null se a estrada não existir ou a API falhar.
     */
    public function road(string $roadRef, bool $comSessoes = true): ?array
    {
        $url = '/roads/'.rawurlencode($roadRef);
        $limite = $comSessoes ? 100 : 1; // 100 é o máximo que a API aceita
        $offset = 0;
        $perfil = null;
        $sessoes = [];

        do {
            $resposta = $this->http()->get($url, ['limit' => $limite, 'offset' => $offset]);

            if (! $resposta->successful()) {
                break;
            }

            $perfil ??= $resposta->json();
            $pagina = $resposta->json('sessions.items', []);
            $total = (int) $resposta->json('sessions.total', 0);
            $sessoes = array_merge($sessoes, $pagina);
            $offset += $limite;
        } while ($comSessoes && count($pagina) === $limite && count($sessoes) < $total);

        if ($perfil === null) {
            return null;
        }

        $perfil['sessions'] = $sessoes;

        return $perfil;
    }

    /**
     * Todas as sessões, juntando as de cada estrada: a API não tem uma lista geral de sessões, só as sessões dentro
     * de /roads/{road_ref}. Pede as estradas em paralelo e guarda o resultado em cache durante 10 minutos.
     *
     * Cada sessão: session_id, vehicle_id, inicio, fim (ISO, UTC) e estradas, a lista das suas passagens por cada
     * estrada, por ordem: road_ref, inicio, fim, passagens, dist_m, velocidade, condicao, concordancia, trafego.
     */
    public function sessoes(bool $atualizar = false): array
    {
        if ($atualizar) {
            Cache::forget('iamgr.sessoes');
        }

        if (($guardado = Cache::get('iamgr.sessoes')) !== null) {
            return $guardado;
        }

        $sessoes = $this->juntarSessoes();

        // se a API falhou não guarda, para tentar outra vez no próximo pedido
        if ($sessoes) {
            Cache::put('iamgr.sessoes', $sessoes, now()->addMinutes(10));
        }

        return $sessoes;
    }

    private function juntarSessoes(): array
    {
        $refs = collect($this->roads())->pluck('road_ref')->filter()->values();
        $limite = 100; // máximo que a API aceita

        $respostas = Http::pool(fn (Pool $pool) => $refs->map(fn ($ref) => $pool->as($ref)
            ->baseUrl(config('services.iamgr.url'))
            ->timeout(120)
            ->acceptJson()
            ->get('/roads/'.rawurlencode($ref), ['limit' => $limite, 'offset' => 0]))
            ->all());

        $passagens = collect();

        foreach ($respostas as $ref => $resposta) {
            if (! $resposta instanceof Response || ! $resposta->successful()) {
                continue;
            }

            $itens = $resposta->json('sessions.items', []);
            $total = (int) $resposta->json('sessions.total', 0);

            // estradas com mais de 100 sessões: as páginas seguintes
            for ($offset = $limite; $offset < $total; $offset += $limite) {
                $pagina = $this->http()->get('/roads/'.rawurlencode($ref), ['limit' => $limite, 'offset' => $offset]);
                if (! $pagina->successful()) {
                    break;
                }
                $itens = array_merge($itens, $pagina->json('sessions.items', []));
            }

            foreach ($itens as $s) {
                $passagens->push([
                    'session_id' => $s['session_id'],
                    'vehicle_id' => $s['vehicle_id'],
                    'road_ref' => $ref,
                    'inicio' => $s['inicio'],
                    'fim' => $s['fim'],
                    'passagens' => $s['pass_count'],
                    'dist_m' => $s['dist_m'],
                    'velocidade' => $s['median_speed_kmh'],
                    'condicao' => $s['own_road_condition'],
                    'concordancia' => $s['agreement'],
                    'trafego' => $s['traffic_flow'],
                ]);
            }
        }

        return $passagens
            ->groupBy('session_id')
            ->map(fn ($p) => [
                'session_id' => $p->first()['session_id'],
                'vehicle_id' => $p->first()['vehicle_id'],
                'inicio' => $p->min('inicio'),
                'fim' => $p->max('fim'),
                'estradas' => $p->sortBy('inicio')
                    ->map(fn ($x) => collect($x)->except(['session_id', 'vehicle_id'])->all())
                    ->values()
                    ->all(),
            ])
            ->sortByDesc('inicio')
            ->values()
            ->all();
    }

    public static function condicao(?string $classe): string
    {
        return self::CONDICOES[$classe] ?? (string) $classe;
    }

    public static function trafego(?string $classe): string
    {
        return self::TRAFEGO[$classe] ?? (string) $classe;
    }
}
