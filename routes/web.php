<?php

use App\Http\Livewire\Dashboard\Home;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/home', Home::class);
