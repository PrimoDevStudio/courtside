<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    use HasFactory;

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    /** Cancelled after the cut-off. Counts towards the no-show limit. */
    public const LATE_CANCELLED = 'late_cancelled';

    public const NO_SHOW = 'no_show';

    protected $attributes = ['status' => self::CONFIRMED];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_peak' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Booking $booking) {
            $booking->slot_key = $booking->status === self::CONFIRMED
                ? $booking->resource_id.'@'.$booking->starts_at->format('Y-m-d H:i')
                : null;
        });
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', self::CONFIRMED);
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->confirmed()->where('ends_at', '>', now());
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::CONFIRMED;
    }

    public function freeCancellationUntil(): Carbon
    {
        return $this->starts_at->copy()->subMinutes($this->resource->facility->cancel_cutoff_minutes);
    }

    public function canCancelFreely(): bool
    {
        return now()->lt($this->freeCancellationUntil());
    }
}
