<?php

namespace App\Livewire\Admin;

use App\Models\Facility;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Rules extends Component
{
    #[Url(as: 'f')]
    public ?int $facilityId = null;

    public array $form = [];

    /** @var array<int, array{open: bool, opens_at: string, closes_at: string}> */
    public array $hours = [];

    public ?string $notice = null;

    public const FIELDS = [
        'slot_minutes', 'buffer_minutes', 'peak_starts', 'peak_ends', 'booking_window_days',
        'max_active_per_member', 'max_peak_per_week', 'cancel_cutoff_minutes', 'no_show_limit',
        'no_show_window_days', 'no_show_pause_days', 'waitlist_hold_minutes',
    ];

    public function mount(): void
    {
        $this->facilityId ??= Facility::orderBy('sort')->value('id');
        $this->load();
    }

    public function updatedFacilityId(): void
    {
        $this->load();
    }

    private function load(): void
    {
        $facility = Facility::with('openingHours')->findOrFail($this->facilityId);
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
    }

    public function save(): void
    {
        $data = $this->validate([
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
        ])['form'];

        $data['peak_starts'] = $data['peak_starts'] ?: null;
        $data['peak_ends'] = $data['peak_ends'] ?: null;

        $facility = Facility::findOrFail($this->facilityId);
        $facility->update($data);

        $facility->openingHours()->delete();
        foreach ($this->hours as $weekday => $h) {
            if ($h['open'] && $h['opens_at'] < $h['closes_at']) {
                $facility->openingHours()->create(['weekday' => $weekday, 'opens_at' => $h['opens_at'], 'closes_at' => $h['closes_at']]);
            }
        }

        $this->notice = 'Saved. New rules apply to bookings made from now on.';
    }

    public function render()
    {
        return view('livewire.admin.rules', [
            'facilities' => Facility::orderBy('sort')->get(),
            'days' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        ])->title('Booking rules');
    }
}
