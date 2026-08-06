<?php

use App\Livewire\Settings\Appearance;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('settings', 'settings/appearance');

    Route::get('settings/appearance', Appearance::class)->name('appearance.edit');
});
