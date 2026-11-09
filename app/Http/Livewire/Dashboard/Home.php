<?php

namespace App\Http\Livewire\Dashboard;

use Illuminate\Support\Facades\Http;
use Livewire\Component;

class Home extends Component
{
    public $roads;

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
