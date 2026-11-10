<?php

namespace App\Http\Livewire\Dashboard;

use Livewire\Component;

class Sessoes extends Component
{
    public function render()
    {
        return view('livewire.dashboard.sessoes')->extends('layouts.app');
    }
}
