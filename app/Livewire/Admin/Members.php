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

    public bool $importing = false;

    public string $paste = '';

    /** @var list<array{name: string, email: string, unit: string, problem: string|null}> */
    public array $preview = [];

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

    /**
     * Rows pasted from a spreadsheet or a CSV file: name, email and an optional unit,
     * separated by commas or tabs. A header row is skipped.
     */
    public function previewImport(): void
    {
        $existing = User::pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $seen = [];
        $this->preview = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($this->paste)) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cols = array_map('trim', str_getcsv($line, str_contains($line, "\t") ? "\t" : ','));
            [$name, $email, $unit] = array_pad($cols, 3, '');
            $email = strtolower($email);

            if (! $this->preview && ! filter_var($email, FILTER_VALIDATE_EMAIL) && str_contains(strtolower($line), 'email')) {
                continue;
            }

            $problem = match (true) {
                $name === '' => 'No name',
                ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'Not a valid email',
                isset($existing[$email]) => 'Already a member',
                isset($seen[$email]) => 'Listed twice',
                default => null,
            };

            $seen[$email] = true;
            $this->preview[] = ['name' => $name, 'email' => $email, 'unit' => mb_substr($unit, 0, 40), 'problem' => $problem];

            if (count($this->preview) >= 1000) {
                break;
            }
        }
    }

    public function import(): void
    {
        $this->previewImport();
        $count = 0;

        foreach ($this->preview as $row) {
            if ($row['problem']) {
                continue;
            }

            $user = User::create([
                'name' => $row['name'],
                'email' => $row['email'],
                'unit_id' => $row['unit'] !== '' ? Unit::firstOrCreate(['name' => $row['unit']])->id : null,
                'password' => Str::random(40),
            ]);

            Password::sendResetLink(['email' => $user->email]);
            $count++;
        }

        $skipped = count($this->preview) - $count;
        $this->notice = "Imported {$count} ".Str::plural('member', $count).' and emailed each an invite.'.($skipped ? " Skipped {$skipped}." : '');
        $this->reset(['paste', 'preview', 'importing']);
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
