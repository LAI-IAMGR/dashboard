<?php

namespace App\Http\Livewire\Dashboard;

use App\Services\IamgrApi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Compara a mesma estrada em dias diferentes. A API não filtra por data, por isso as sessões da estrada são todas
 * pedidas uma vez e os filtros (dias, veículos, horas) e as métricas são calculados aqui.
 */
class Comparar extends Component
{
    public const MAX_DIAS = 4;

    // cor de cada dia escolhido, pela ordem em que aparecem
    public const CORES_DIAS = ['#0d6efd', '#d63384', '#fd7e14', '#20c997'];

    // métricas que se podem escolher: chave => [nome, tipo, unidade da diferença entre dias]
    public const METRICAS = [
        'sessoes' => ['Sessões', 'numero', ''],
        'veiculos' => ['Veículos', 'numero', ''],
        'passagens' => ['Passagens', 'numero', ''],
        'distancia' => ['Distância percorrida (km)', 'numero', 'km'],
        'velocidade' => ['Velocidade mediana (km/h)', 'numero', 'km/h'],
        'concordancia' => ['Concordância com a estrada (%)', 'numero', '%'],
        'piso' => ['Estado do piso (por sessão)', 'distribuicao', ''],
        'trafego' => ['Tráfego (por sessão)', 'distribuicao', ''],
    ];

    public array $roads = [];

    #[Url]
    public string $estrada = '';

    // sessões da estrada já com o dia e a hora de início (hora de Portugal)
    public array $sessoes = [];
    public array $diasDisponiveis = [];
    public array $veiculosDisponiveis = [];

    // filtros
    public array $dias = [];
    public array $veiculos = [];   // vazio = todos
    public int $horaDe = 0;
    public int $horaAte = 23;
    public array $metricas = [];

    public function mount(IamgrApi $api)
    {
        $this->roads = collect($api->roads())->pluck('road_ref')->filter()->values()->all();
        $this->metricas = array_keys(self::METRICAS);

        if ($this->estrada) {
            $this->carregar($api);
        }
    }

    public function updatedEstrada(IamgrApi $api)
    {
        $this->carregar($api);
    }

    public function updatedDias()
    {
        $this->dias = collect($this->dias)
            ->filter(fn ($d) => in_array($d, $this->diasDisponiveis, true))
            ->unique()
            ->sort()
            ->take(self::MAX_DIAS)
            ->values()
            ->all();
    }

    public function limparFiltros()
    {
        $this->veiculos = [];
        $this->horaDe = 0;
        $this->horaAte = 23;
        $this->metricas = array_keys(self::METRICAS);
    }

    private function carregar(IamgrApi $api)
    {
        $this->sessoes = [];
        $this->diasDisponiveis = [];
        $this->veiculosDisponiveis = [];
        $this->dias = [];
        $this->veiculos = [];

        if (! in_array($this->estrada, $this->roads, true)) {
            $this->estrada = '';
            return;
        }

        $perfil = $api->road($this->estrada);

        $this->sessoes = collect($perfil['sessions'] ?? [])
            ->map(function ($s) {
                $inicio = Carbon::parse($s['inicio'])->setTimezone('Europe/Lisbon');

                return [
                    'session_id' => $s['session_id'],
                    'vehicle_id' => $s['vehicle_id'],
                    'dia' => $inicio->toDateString(),
                    'hora' => $inicio->hour,
                    'inicio' => $inicio->format('H:i'),
                    'passagens' => $s['pass_count'],
                    'dist_m' => $s['dist_m'],
                    'velocidade' => $s['median_speed_kmh'],
                    'condicao' => $s['own_road_condition'],
                    'concordancia' => $s['agreement'],
                    'trafego' => $s['traffic_flow'],
                ];
            })
            ->all();

        $this->diasDisponiveis = collect($this->sessoes)->pluck('dia')->unique()->sortDesc()->values()->all();
        $this->veiculosDisponiveis = collect($this->sessoes)->pluck('vehicle_id')->unique()->sort()->values()->all();

        // começa a comparar os dois dias mais recentes
        $this->dias = collect($this->diasDisponiveis)->take(2)->sort()->values()->all();
    }

    /** As sessões de um dia que passam os filtros de veículo e hora. */
    private function sessoesDoDia(string $dia): Collection
    {
        return collect($this->sessoes)
            ->where('dia', $dia)
            ->filter(fn ($s) => ! $this->veiculos || in_array($s['vehicle_id'], $this->veiculos, true))
            ->filter(fn ($s) => $this->horaDe <= $this->horaAte
                ? $s['hora'] >= $this->horaDe && $s['hora'] <= $this->horaAte
                : $s['hora'] >= $this->horaDe || $s['hora'] <= $this->horaAte); // intervalo que passa a meia-noite
    }

    private static function mediana(Collection $valores): ?float
    {
        $v = $valores->filter(fn ($x) => $x !== null)->sort()->values();
        $n = $v->count();

        if ($n === 0) {
            return null;
        }

        return $n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2;
    }

    private static function distribuicao(Collection $classes): array
    {
        $total = $classes->count();

        return $total ? $classes->countBy()->map(fn ($n) => $n / $total)->all() : [];
    }

    /** Para cada dia escolhido: as suas sessões e o valor de cada métrica. */
    private function resultados(): array
    {
        return collect($this->dias)->mapWithKeys(function ($dia) {
            $s = $this->sessoesDoDia($dia);
            $concordancia = $s->pluck('concordancia')->filter(fn ($x) => $x !== null);

            return [$dia => [
                'sessoes_lista' => $s->sortBy('inicio')->values()->all(),
                'sessoes' => $s->count(),
                'veiculos' => $s->pluck('vehicle_id')->unique()->count(),
                'passagens' => $s->sum('passagens'),
                'distancia' => round($s->sum('dist_m') / 1000, 1),
                'velocidade' => ($m = self::mediana($s->pluck('velocidade'))) !== null ? (int) round($m) : null,
                'concordancia' => $concordancia->isNotEmpty() ? (int) round($concordancia->avg() * 100) : null,
                'piso' => self::distribuicao($s->pluck('condicao')),
                'trafego' => self::distribuicao($s->pluck('trafego')),
            ]];
        })->all();
    }

    public function render()
    {
        return view('livewire.dashboard.comparar', [
            'resultados' => $this->resultados(),
        ])->extends('layouts.app');
    }
}
