<?php

use App\Livewire\Dashboard;
use App\Livewire\Subtasks;
use App\Livewire\Tickets;
use App\Livewire\Users;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::get('tickets', Tickets\Index::class)->name('tickets.index');
    Route::get('tickets/create', Tickets\Form::class)->name('tickets.create');
    Route::get('tickets/{ticket}', Tickets\Show::class)->name('tickets.show');
    Route::get('tickets/{ticket}/edit', Tickets\Form::class)->name('tickets.edit');

    Route::get('my-tickets', Tickets\Index::class)->name('my-tickets');
    Route::get('my-subtasks', Subtasks\Index::class)->name('subtasks.index');

    Route::get('team', Users\Index::class)->name('users.index');
});

require __DIR__.'/settings.php';
