<?php

namespace App\Livewire\Admin;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Members extends Component
{
    use WithPagination;

    public string $search = '';

    public string $name = '';

    public string $email = '';

    public string $unit = '';

    public string $role = 'member';

    public ?string $notice = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function invite(): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'unit' => 'nullable|string|max:40',
            'role' => 'required|in:member,admin',
        ]);

        $unit = $this->unit ? Unit::firstOrCreate(['name' => trim($this->unit)]) : null;

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'unit_id' => $unit?->id,
            'role' => $this->role,
            'password' => Str::random(40),
        ]);

        // The member chooses their own password from the emailed link.
        Password::sendResetLink(['email' => $user->email]);

        $this->notice = "Invited {$user->name}. They'll get an email to set a password.";
        $this->reset(['name', 'email', 'unit', 'role']);
    }

    public function render()
    {
        $members = User::with('unit')
            ->withCount(['bookings as upcoming_count' => fn ($q) => $q->upcoming()])
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
                ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%{$this->search}%"))))
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.admin.members', compact('members'))->title('Members');
    }
}
