<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Equipo')]
class Index extends Component
{
    public bool $showForm = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public bool $is_admin = false;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    /**
     * Open the form to add a team member.
     */
    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->reset(['name', 'email', 'password', 'is_admin']);
        $this->resetValidation();
        $this->showForm = true;
    }

    /**
     * Register a new team member.
     */
    public function save(): void
    {
        $this->authorize('create', User::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'is_admin' => ['boolean'],
        ]);

        User::create($validated);

        $this->reset(['name', 'email', 'password', 'is_admin']);
        $this->showForm = false;

        session()->flash('status', 'Usuario creado correctamente.');
    }

    /**
     * Grant or revoke lead engineer rights.
     */
    public function toggleAdmin(User $user): void
    {
        $this->authorize('update', $user);

        abort_if($user->id === Auth::id(), 403);

        $user->update(['is_admin' => ! $user->is_admin]);
    }

    /**
     * @return Collection<int, User>
     */
    public function getMembersProperty(): Collection
    {
        return User::query()
            ->withCount(['ticketsAssigned', 'subtasksAssigned'])
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.users.index');
    }
}
