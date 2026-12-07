<?php

namespace App\Livewire\Admin;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Resource;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Facilities extends Component
{
    #[Url(as: 'f')]
    public ?int $facilityId = null;

    public string $name = '';

    public array $form = [];

    /** @var array<int, array{open: bool, opens_at: string, closes_at: string}> */
    public array $hours = [];

    /** @var list<array{id: int|null, name: string, active: bool}> */
    public array $resources = [];

    public bool $creating = false;

    public array $new = ['name' => '', 'unit' => 'Court', 'count' => 2, 'slot_minutes' => 60];

    public ?string $notice = null;

    public ?string $error = null;

    public const FIELDS = [
        'slot_minutes', 'buffer_minutes', 'peak_starts', 'peak_ends', 'booking_window_days',
        'max_active_per_member', 'max_peak_per_week', 'cancel_cutoff_minutes', 'no_show_limit',
        'no_show_window_days', 'no_show_pause_days', 'waitlist_hold_minutes',
    ];

    public function mount(): void
    {
        $this->facilityId ??= Facility::orderByRaw('archived_at is not null')->orderBy('sort')->value('id');
        $this->creating = $this->facilityId === null;

        if ($this->facilityId) {
            $this->load();
        }
    }

    public function choose(int $id): void
    {
        $this->facilityId = $id;
        $this->creating = false;
        $this->notice = null;
        $this->error = null;
        $this->resetValidation();
        $this->load();
    }

    public function startCreating(): void
    {
        $this->creating = true;
        $this->notice = null;
        $this->resetValidation();
    }

    private function load(): void
    {
        $facility = Facility::with(['openingHours', 'resources'])->findOrFail($this->facilityId);
        $this->name = $facility->name;
        $this->form = collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $facility->{$f}])->all();
        foreach (['peak_starts', 'peak_ends'] as $t) {
            $this->form[$t] = $this->form[$t] ? substr($this->form[$t], 0, 5) : '';
        }

        $this->hours = [];
        foreach (range(0, 6) as $d) {
            $h = $facility->openingHours->firstWhere('weekday', $d);
            $this->hours[$d] = [
                'open' => (bool) $h,
                'opens_at' => $h ? substr($h->opens_at, 0, 5) : '06:00',
                'closes_at' => $h ? substr($h->closes_at, 0, 5) : '21:00',
            ];
        }

        $this->resources = $facility->resources
            ->map(fn (Resource $r) => ['id' => $r->id, 'name' => $r->name, 'active' => $r->active])
            ->values()->all();
    }

    public function create(): void
    {
        $data = $this->validate([
            'new.name' => 'required|string|max:60',
            'new.unit' => 'required|string|max:30',
            'new.count' => 'required|integer|min:1|max:30',
            'new.slot_minutes' => 'required|integer|min:10|max:240',
        ], [], ['new.name' => 'name', 'new.unit' => 'what to call each one', 'new.count' => 'how many', 'new.slot_minutes' => 'slot length'])['new'];

        $slug = Str::slug($data['name']) ?: 'facility';
        $base = $slug;
        for ($i = 2; Facility::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $facility = Facility::create([
            'name' => $data['name'],
            'slug' => $slug,
            'slot_minutes' => $data['slot_minutes'],
            'sort' => (int) Facility::max('sort') + 1,
        ]);

        foreach (range(1, $data['count']) as $n) {
            $facility->resources()->create(['name' => trim($data['unit']).' '.$n, 'sort' => $n]);
        }

        foreach (range(0, 6) as $day) {
            $facility->openingHours()->create(['weekday' => $day, 'opens_at' => '06:00', 'closes_at' => '21:00']);
        }

        $this->new = ['name' => '', 'unit' => 'Court', 'count' => 2, 'slot_minutes' => 60];
        $this->choose($facility->id);
        $this->notice = "{$facility->name} is set up and open to members. Adjust its hours and rules below.";
    }

    public function addResource(): void
    {
        $last = collect($this->resources)->last();
        $guess = match (true) {
            $last && preg_match('/^(.*?)(\d+)$/', $last['name'], $m) === 1 => $m[1].((int) $m[2] + 1),
            $last && preg_match('/^(.*\s)([A-Y])$/', $last['name'], $m) === 1 => $m[1].chr(ord($m[2]) + 1),
            default => 'New '.(count($this->resources) + 1),
        };
        $this->resources[] = ['id' => null, 'name' => $guess, 'active' => true];
    }

    public function removeResource(int $index): void
    {
        $row = $this->resources[$index] ?? null;
        if (! $row) {
            return;
        }

        if ($row['id'] && Resource::find($row['id'])?->bookings()->exists()) {
            $this->resources[$index]['active'] = false;
            $this->error = "{$row['name']} has bookings, so it was switched off instead of deleted. Its history stays.";

            return;
        }

        array_splice($this->resources, $index, 1);
    }

    public function save(): void
    {
        $this->error = null;
        $data = $this->validate([
            'name' => 'required|string|max:60',
            'resources' => 'required|array|min:1',
            'resources.*.name' => 'required|string|max:40|distinct',
            'form.slot_minutes' => 'required|integer|min:10|max:240',
            'form.buffer_minutes' => 'required|integer|min:0|max:60',
            'form.peak_starts' => 'nullable|date_format:H:i',
            'form.peak_ends' => 'nullable|date_format:H:i|after:form.peak_starts',
            'form.booking_window_days' => 'required|integer|min:1|max:90',
            'form.max_active_per_member' => 'required|integer|min:1|max:50',
            'form.max_peak_per_week' => 'required|integer|min:0|max:50',
            'form.cancel_cutoff_minutes' => 'required|integer|min:0|max:10080',
            'form.no_show_limit' => 'required|integer|min:0|max:20',
            'form.no_show_window_days' => 'required|integer|min:1|max:365',
            'form.no_show_pause_days' => 'required|integer|min:0|max:90',
            'form.waitlist_hold_minutes' => 'required|integer|min:5|max:1440',
            'hours.*.opens_at' => 'required|date_format:H:i',
            'hours.*.closes_at' => 'required|date_format:H:i',
        ], [
            'resources.*.name.distinct' => 'Each one needs its own name.',
        ]);

        $rules = $data['form'];
        $rules['peak_starts'] = $rules['peak_starts'] ?: null;
        $rules['peak_ends'] = $rules['peak_ends'] ?: null;

        $facility = Facility::findOrFail($this->facilityId);
        $facility->update(['name' => $data['name']] + $rules);

        $keep = [];
        foreach (array_values($this->resources) as $i => $row) {
            $resource = $row['id'] ? $facility->resources()->findOrFail($row['id']) : new Resource(['facility_id' => $facility->id]);
            $resource->fill(['name' => trim($row['name']), 'active' => (bool) $row['active'], 'sort' => $i])->save();
            $keep[] = $resource->id;
        }
        $facility->resources()->whereNotIn('id', $keep)->whereDoesntHave('bookings')->delete();

        $facility->openingHours()->delete();
        foreach ($this->hours as $weekday => $h) {
            if ($h['open'] && $h['opens_at'] < $h['closes_at']) {
                $facility->openingHours()->create(['weekday' => $weekday, 'opens_at' => $h['opens_at'], 'closes_at' => $h['closes_at']]);
            }
        }

        $this->load();
        $this->notice = 'Saved. New rules apply to bookings made from now on.';
    }

    public function move(int $direction): void
    {
        $list = Facility::whereNull('archived_at')->orderBy('sort')->orderBy('id')->get()->values();
        $index = $list->search(fn ($f) => $f->id === $this->facilityId);
        $swap = $index === false ? null : $list->get($index + $direction);

        if (! $swap) {
            return;
        }

        $list[$index] = $swap;
        $list[$index + $direction] = Facility::find($this->facilityId);
        $list->each(fn ($f, $i) => $f->update(['sort' => $i]));
    }

    public function archive(): void
    {
        $facility = Facility::findOrFail($this->facilityId);
        $facility->update(['archived_at' => $facility->archived_at ? null : now()]);

        $this->notice = $facility->archived_at
            ? "{$facility->name} is archived. Members no longer see it; past bookings are kept."
            : "{$facility->name} is back and open to members.";
    }

    public function render()
    {
        $current = $this->facilityId ? Facility::withCount(['resources'])->find($this->facilityId) : null;

        return view('livewire.admin.facilities', [
            'facilities' => Facility::withCount('resources')->orderByRaw('archived_at is not null')->orderBy('sort')->orderBy('id')->get(),
            'current' => $current,
            'upcoming' => $current ? Booking::upcoming()->whereIn('resource_id', $current->resources()->pluck('id'))->count() : 0,
            'days' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        ])->title('Facilities');
    }
}
