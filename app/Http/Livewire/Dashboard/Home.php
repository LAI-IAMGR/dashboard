<?php

namespace App\Http\Livewire\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Component;

class Home extends Component
{
    public $roads;
    public $selectedRoad;
    public $sessaoSelecionada = null;

    // DADOS DE PAGINAÇÃO
    public int $pagina = 1;
    public int $porPagina = 5;
    public int $totalSessoes = 0;

    public $data;
    public array $diasDisponiveis = [];


    public function mount()
    {
        $roads = Http::timeout(10)
            ->acceptJson()
            ->get(env('API_ENDPOINT').'/janelas/roads');

        if ($roads->successful()) {
            $this->roads = collect($roads->json())
                ->pluck('road_ref')
                ->filter()
                ->unique()
                ->values()
                ->all();
        } else {
            $this->roads = [];
        }   
    }

    public function changeRoad()
    {
        $this->data = null;
        $this->carregarDias();
        $this->recarregarLista();
    }

    public function updatedData()
    {
        $this->recarregarLista();
    }

    private function recarregarLista()
    {
        $this->pagina = 1;
        $this->sessaoSelecionada = null;
        $this->dispatch('limpar-mapa');
        $this->carregarSessoes();
    }

    /**
     * Dias (hora de Portugal) em que a estrada escolhida tem sessões, para o filtro de data
     * só oferecer esses. Conta todos os dias entre o início e o fim de cada sessão, para
     * incluir as viagens que passam a meia-noite.
     */
    private function carregarDias()
    {
        $this->diasDisponiveis = [];

        if (! $this->selectedRoad) {
            return;
        }

        $resposta = Http::timeout(10)
            ->acceptJson()
            ->get(env('API_ENDPOINT').'/sessions', [
                'road_ref' => $this->selectedRoad,
                'limit' => 1000, // máximo que a API aceita
            ]);

        if (! $resposta->successful()) {
            return;
        }

        $this->diasDisponiveis = collect($resposta->json('items'))
            ->flatMap(function ($s) {
                $dia = Carbon::parse($s['inicio'])->setTimezone('Europe/Lisbon')->startOfDay();
                $fim = Carbon::parse($s['fim'])->setTimezone('Europe/Lisbon')->startOfDay();
                $dias = [];
                for (; $dia->lte($fim); $dia->addDay()) {
                    $dias[] = $dia->toDateString();
                }
                return $dias;
            })
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Intervalo do dia escolhido (hora de Portugal) nos filtros inicio_from / inicio_to da API:
     * devolve as sessões com pelo menos uma janela nessa estrada a começar nesse dia.
     */
    private function filtroData(): array
    {
        if (! $this->data) {
            return [];
        }

        $dia = Carbon::parse($this->data, 'Europe/Lisbon');

        return [
            'inicio_from' => $dia->copy()->startOfDay()->toIso8601String(),
            'inicio_to' => $dia->copy()->endOfDay()->toIso8601String(),
        ];
    }

    public function irParaPagina(int $pagina)
    {
        $this->pagina = max(1, min($pagina, $this->totalPaginas()));
        $this->carregarSessoes();
    }

    public function totalPaginas(): int
    {
        return max(1, (int) ceil($this->totalSessoes / $this->porPagina));
    }

    private function carregarSessoes()
    {
        $this->totalSessoes = 0;

        if ($this->selectedRoad) {
            $points = Http::timeout(10)
                ->acceptJson()
                ->get(env('API_ENDPOINT').'/sessions', array_filter([
                    'road_ref' => $this->selectedRoad,
                    'limit' => $this->porPagina,
                    'offset' => ($this->pagina - 1) * $this->porPagina,
                    ...$this->filtroData(),
                ]));

            if ($points->successful()) {
                $this->totalSessoes = (int) $points->json('total', 0);

                $this->pontos = collect($points->json('items'))
                    ->map(fn ($s) => [
                        'session_id' => $s['session_id'],
                        'vehicle_id' => $s['vehicle_id'],
                        'inicio' => date('d-m-Y H:i:s', strtotime($s['inicio'])),
                        'janelas' => $s['janelas'],
                        'dist_km' => round($s['total_dist_m'] / 1000, 1),
                    ])
                    ->all();
            } else {
                $this->pontos = [];
            }
        } else {
            $this->pontos = [];
        }
    }

    public function selecionarJanela($session_id)
    {
        $this->sessaoSelecionada = (int) $session_id;

        $janela = Http::timeout(10)
            ->acceptJson()
            ->get(env('API_ENDPOINT').'/sessions/'.$session_id);

        if ($janela->successful()) {

            // abaixo desta confiança a previsão é mostrada como "unknown"
            $confMin = (float) $janela->json('conf_min', 0.5);
            $previsao = fn ($pred, $conf) => ($pred && (float) $conf >= $confMin) ? $pred : 'unknown';

            $janelas = collect($janela->json('segments'))
                ->where('road_ref', $this->selectedRoad)
                ->sortBy('inicio');

            $janelas = $janelas
                ->map(fn ($j) => [
                    'janela_key' => $j['janela_key'],
                    'inicio' => $j['inicio'],
                    'fim' => $j['fim'],
                    'estrada' => $j['road_ref'] ?? $j['osm_name'] ?? 'Desconhecida',
                    'regime' => $j['regime'] ?? null,
                    'dist_m' => round($j['dist_m'] ?? 0),
                    'velocidade' => round($j['avg_speed_kmh'] ?? 0, 1),
                    'limite' => $j['speed_limit_kmh'] ?? null,
                    'condicao' => $previsao($j['road_condition_pred'] ?? null, $j['road_condition_conf'] ?? 0),
                    'condicao_conf' => round(($j['road_condition_conf'] ?? 0) * 100),
                    'trafego' => $previsao($j['traffic_flow_pred'] ?? null, $j['traffic_flow_conf'] ?? 0),
                    'trafego_conf' => round(($j['traffic_flow_conf'] ?? 0) * 100),
                    'trajeto' => collect($j['trajeto'] ?? [])
                        ->map(fn ($c) => ['lat' => (float) $c[0], 'lng' => (float) $c[1]])
                        ->all(),
                ])
                ->filter(fn ($j) => count($j['trajeto']) > 0)
                ->values()
                ->all();

            $this->dispatch('mostrar-janelas', janelas: $janelas);
        } else {
            // Handle error, e.g., show a notification
        }
    }

    public array $pontos = [
        ['lat' => 39.4889393, 'lng' => -8.2670314, 'nome' => 'Abrantes'],
        ['lat' => 38.7169, 'lng' => -9.139, 'nome' => 'Lisboa'],
        ['lat' => 41.1579, 'lng' => -8.6291, 'nome' => 'Porto'],
    ];

    public function render()
    {
        return view('livewire.dashboard.home')->extends('layouts.app');
    }
}
