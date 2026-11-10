<?php

namespace App\Http\Livewire\Dashboard;

use Illuminate\Support\Facades\Http;
use Livewire\Component;

class Home extends Component
{
    public $roads;
    public $selectedRoad;

    // DADOS DE PAGINAÇÃO
    public int $pagina = 1;
    public int $porPagina = 5;
    public int $totalSessoes = 0;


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
        $this->pagina = 1;
        $this->carregarSessoes();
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
                ->get(env('API_ENDPOINT').'/sessions', [
                    'road_ref' => $this->selectedRoad,
                    'limit' => $this->porPagina,
                    'offset' => ($this->pagina - 1) * $this->porPagina,
                ]);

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
        $janela = Http::timeout(10)
            ->acceptJson()
            ->get(env('API_ENDPOINT').'/sessions/'.$session_id);

        if ($janela->successful()) {

            $janelas = collect($janela->json('segments'))
                ->where('road_ref', $this->selectedRoad)
                ->sortBy('inicio');

            $janelas = $janelas
                ->map(fn ($j) => [
                    'janela_key' => $j['janela_key'],
                    'inicio' => $j['inicio'],
                    'fim' => $j['fim'],
                    'estrada' => $j['road_ref'] ?? $j['osm_name'] ?? 'Desconhecida',
                    'dist_m' => round($j['dist_m'] ?? 0),
                    'velocidade' => round($j['avg_speed_kmh'] ?? 0, 1),
                    'limite' => $j['speed_limit_kmh'],
                    'condicao' => $j['road_condition_pred'],
                    'piso' => $j['surface_type_pred'],
                    'speed_compliance_label' => $j['speed_compliance_label'],
                'traffic_flow_label' => $j['traffic_flow_label'],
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
