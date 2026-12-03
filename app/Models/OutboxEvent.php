<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transactional outbox event: ditulis dalam transaksi DB yang sama dengan perubahan state,
 * lalu diproses oleh publisher setelah commit secara idempoten.
 */
class OutboxEvent extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
