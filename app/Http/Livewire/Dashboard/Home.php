<?php

namespace App\Http\Livewire\Dashboard;

use App\Services\IamgrApi;
use Livewire\Component;

class Home extends Component
{
    // estradas para o select: road_ref => resumo (GET /roads)
    public array $roads = [];
    public $selectedRoad = '';

    // perfil da estrada escolhida (GET /roads/{road_ref}), sem os segmentos nem as sessões
    public ?array $estrada = null;

    public function mount(IamgrApi $api)
    {
        $this->roads = collect($api->roads())
            ->filter(fn ($r) => ! empty($r['road_ref']))
            ->keyBy('road_ref')
            ->all();
    }

    public function updatedSelectedRoad(IamgrApi $api)
    {
        $this->estrada = null;

        if (! $this->selectedRoad || ! isset($this->roads[$this->selectedRoad])) {
            $this->dispatch('limpar-mapa');
            return;
        }

        $perfil = $api->road($this->selectedRoad, comSessoes: false);

        if (! $perfil) {
            $this->dispatch('limpar-mapa');
            return;
        }

        $segmentos = $perfil['segments'] ?? [];
        unset($perfil['segments'], $perfil['sessions']);
        $this->estrada = $perfil;

        $this->dispatch('mostrar-segmentos', segmentos: collect($segmentos)
            ->map(fn ($s) => [
                'lat' => (float) $s['latitude'],
                'lng' => (float) $s['longitude'],
                'nome' => $s['osm_name'] ?? $this->selectedRoad,
                'condicao' => $s['road_condition'],
                'condicao_nome' => IamgrApi::condicao($s['road_condition']),
                'cor' => IamgrApi::CORES_CONDICAO[$s['road_condition']] ?? '#6c757d',
                'confianca' => round($s['road_condition_conf'] * 100),
                'sessoes' => $s['profile_sessions'],
                'trafego' => IamgrApi::trafego($s['traffic_flow']),
            ])
            ->values()
            ->all());
    }

    public function render()
    {
        return view('livewire.dashboard.home')->extends('layouts.app');
    }
}
