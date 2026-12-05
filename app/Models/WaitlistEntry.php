<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    public const WAITING = 'waiting';

    public const OFFERED = 'offered';

    public const ACCEPTED = 'accepted';

    public const PASSED = 'passed';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    protected $attributes = ['status' => self::WAITING];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'offer_expires_at' => 'datetime'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function offeredResource(): BelongsTo
    {
        return $this->belongsTo(Resource::class, 'offered_resource_id');
    }

    public function isLiveOffer(): bool
    {
        return $this->status === self::OFFERED && $this->offer_expires_at?->isFuture();
    }
}
