<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantSuspendedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public string $ownerName = 'Pemilik Toko',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pemberitahuan: Toko Anda Dinonaktifkan Sementara - PetMarket',
        );
    }

    public function content(): Content
    {
        /** @var view-string $view */
        $view = 'emails.tenant.suspended';

        return new Content(
            view: $view,
        );
    }
}
