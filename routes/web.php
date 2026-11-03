<?php

use App\Livewire\IncidentDetail;
use App\Livewire\IncidentPanel;
use Illuminate\Support\Facades\Route;

Route::get('/', IncidentPanel::class)->name('incidents.index');
Route::get('/incidencias/{incident}', IncidentDetail::class)->name('incidents.show');
