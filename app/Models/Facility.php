<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Facility extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    /** Facilities members can see and book. Archived ones keep their history. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at')->orderBy('sort')->orderBy('id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class)->orderBy('sort')->orderBy('id');
    }

    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class);
    }

    public function waitlist(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    /**
     * Opening and closing time on a given date, or null when closed.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function hoursOn(CarbonInterface $date): ?array
    {
        $hours = $this->openingHours->firstWhere('weekday', $date->dayOfWeek);

        if (! $hours) {
            return null;
        }

        $day = $date->copy()->startOfDay();

        return [
            Carbon::parse($day->toDateString().' '.$hours->opens_at),
            Carbon::parse($day->toDateString().' '.$hours->closes_at),
        ];
    }

    /**
     * Every slot start time on a date, in order.
     *
     * @return list<Carbon>
     */
    public function slotsOn(CarbonInterface $date): array
    {
        $hours = $this->hoursOn($date);

        if (! $hours) {
            return [];
        }

        [$open, $close] = $hours;
        $step = $this->slot_minutes + $this->buffer_minutes;
        $slots = [];

        for ($t = $open->copy(); $t->copy()->addMinutes($this->slot_minutes)->lte($close); $t->addMinutes($step)) {
            $slots[] = $t->copy();
        }

        return $slots;
    }

    public function isSlotStart(CarbonInterface $start): bool
    {
        foreach ($this->slotsOn($start) as $slot) {
            if ($slot->eq($start)) {
                return true;
            }
        }

        return false;
    }

    public function isPeak(CarbonInterface $start): bool
    {
        if (! $this->peak_starts || ! $this->peak_ends) {
            return false;
        }

        $time = $start->format('H:i:s');

        return $time >= $this->normaliseTime($this->peak_starts) && $time < $this->normaliseTime($this->peak_ends);
    }

    public function peakLabel(): ?string
    {
        if (! $this->peak_starts || ! $this->peak_ends) {
            return null;
        }

        return substr($this->normaliseTime($this->peak_starts), 0, 5).'–'.substr($this->normaliseTime($this->peak_ends), 0, 5);
    }

    private function normaliseTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
