<?php

namespace App\Modules\Payments\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Publisher outbox idempoten: hanya berjalan setelah transaksi DB commit (->afterCommit()).
 * Mengunci baris outbox dan menandai `published_at` tepat satu kali.
 */
final class PublishOutboxEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $eventKey) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $row = DB::table('outbox_events')
                ->where('event_key', $this->eventKey)
                ->lockForUpdate()
                ->first();

            if ($row === null || $row->published_at !== null) {
                return;
            }

            DB::table('outbox_events')
                ->where('id', $row->id)
                ->update([
                    'published_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }
}
