<?php

namespace App\Http\Livewire\Dashboard;

use App\Services\IamgrApi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Sessão a sessão, com filtros por veículo, dia, horas e estrada. As sessões vêm de IamgrApi::sessoes() (todas as
 * estradas juntas, em cache); os filtros, a ordem e a paginação são feitos aqui.
 */
class Sessoes extends Component
{
    // listas para os filtros
    public array $diasDisponiveis = [];
    public array $veiculosDisponiveis = [];
    public array $estradasDisponiveis = [];

    // FILTROS 
    #[Url]
    public ?string $dia = null;
    #[Url]
    public array $veiculos = []; 
    #[Url]
    public int $horaDe = 0;
    #[Url]
    public int $horaAte = 23;
    #[Url]
    public string $estrada = '';
    #[Url]
    public string $ordem = 'recentes';

    public int $pagina = 1;
    public int $porPagina = 10;

    public ?int $aberta = null;

    public bool $carregado = false;

    public function carregar(IamgrApi $api)
    {
        $todas = $this->todas($api);

        $this->diasDisponiveis = $todas->pluck('dia')->unique()->sortDesc()->values()->all();
        $this->veiculosDisponiveis = $todas->pluck('vehicle_id')->unique()->sort()->values()->all();
        $this->estradasDisponiveis = $todas->pluck('estradas')->flatten(1)->pluck('road_ref')->unique()->sort()->values()->all();
        $this->carregado = true;
    }

    // qualquer filtro novo volta à primeira página
    public function updated($propriedade)
    {
        if (in_array($propriedade, ['dia', 'veiculos', 'horaDe', 'horaAte', 'estrada', 'ordem'], true)
            || str_starts_with($propriedade, 'veiculos.')) {
            $this->pagina = 1;
            $this->aberta = null;
        }
    }

    public function limparFiltros()
    {
        $this->reset('dia', 'veiculos', 'horaDe', 'horaAte', 'estrada', 'ordem', 'pagina', 'aberta');
    }

    public function atualizar(IamgrApi $api)
    {
        $api->sessoes(atualizar: true);
        $this->carregar($api);
    }

    public function abrir(int $sessionId)
    {
        $this->aberta = $this->aberta === $sessionId ? null : $sessionId;
    }

    public function irParaPagina(int $pagina)
    {
        $this->pagina = max(1, $pagina);
        $this->aberta = null;
    }

    /** Todas as sessões com os totais de cada uma, o dia e a hora de início (hora de Portugal). */
    private function todas(IamgrApi $api): Collection
    {
        return collect($api->sessoes())->map(function ($s) {
            $inicio = Carbon::parse($s['inicio'])->setTimezone('Europe/Lisbon');
            $fim = Carbon::parse($s['fim'])->setTimezone('Europe/Lisbon');
            $estradas = collect($s['estradas']);
            $dist = $estradas->sum('dist_m');
            $comVelocidade = $estradas->filter(fn ($e) => $e['velocidade'] !== null);
            $distComVelocidade = $comVelocidade->sum('dist_m');

            // parte da distância em cada classe de piso / tráfego (cada estrada pesa pelos km que lá fez)
            $porDistancia = fn ($campo) => $dist > 0
                ? $estradas->groupBy($campo)->map(fn ($g) => $g->sum('dist_m') / $dist)->sortDesc()->all()
                : [];

            return [
                ...$s,
                'dia' => $inicio->toDateString(),
                'hora' => $inicio->hour,
                'inicio_local' => $inicio,
                'fim_local' => $fim,
                'duracao_min' => (int) round($inicio->diffInMinutes($fim)),
                'passagens' => $estradas->sum('passagens'),
                'dist_km' => $dist / 1000,
                'velocidade' => $distComVelocidade > 0
                    ? (int) round($comVelocidade->sum(fn ($e) => $e['velocidade'] * $e['dist_m']) / $distComVelocidade)
                    : null,
                'piso' => $porDistancia('condicao'),
                'trafego' => $porDistancia('trafego'),
            ];
        });
    }

    private function filtradas(Collection $todas): Collection
    {
        $filtradas = $todas
            ->when($this->dia, fn ($c) => $c->where('dia', $this->dia))
            ->when($this->veiculos, fn ($c) => $c->whereIn('vehicle_id', $this->veiculos))
            ->when($this->estrada, fn ($c) => $c->filter(
                fn ($s) => collect($s['estradas'])->contains('road_ref', $this->estrada)))
            ->filter(fn ($s) => $this->horaDe <= $this->horaAte
                ? $s['hora'] >= $this->horaDe && $s['hora'] <= $this->horaAte
                : $s['hora'] >= $this->horaDe || $s['hora'] <= $this->horaAte); // intervalo que passa a meia-noite

        return match ($this->ordem) {
            'antigas' => $filtradas->sortBy('inicio'),
            'distancia' => $filtradas->sortByDesc('dist_km'),
            'duracao' => $filtradas->sortByDesc('duracao_min'),
            default => $filtradas->sortByDesc('inicio'),
        };
    }

    public function render(IamgrApi $api)
    {
        if (! $this->carregado) {
            return view('livewire.dashboard.sessoes', ['sessoes' => collect(), 'total' => 0, 'totalPaginas' => 1, 'resumo' => null])
                ->extends('layouts.app');
        }

        $filtradas = $this->filtradas($this->todas($api))->values();
        $totalPaginas = max(1, (int) ceil($filtradas->count() / $this->porPagina));
        $this->pagina = min($this->pagina, $totalPaginas);

        return view('livewire.dashboard.sessoes', [
            'sessoes' => $filtradas->forPage($this->pagina, $this->porPagina)->values(),
            'total' => $filtradas->count(),
            'totalPaginas' => $totalPaginas,
            'resumo' => [
                'veiculos' => $filtradas->pluck('vehicle_id')->unique()->count(),
                'km' => $filtradas->sum('dist_km'),
                'passagens' => $filtradas->sum('passagens'),
            ],
        ])->extends('layouts.app');
    }
}
