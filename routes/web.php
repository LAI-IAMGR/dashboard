<?php

use App\Http\Livewire\Dashboard\Comparar;
use App\Http\Livewire\Dashboard\Home;
use App\Http\Livewire\Dashboard\Sessoes;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/home', Home::class);
Route::get('/sessoes', Sessoes::class)->name('sessoes');
Route::get('/comparar', Comparar::class)->name('comparar');
