<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Daily digest email listing overdue and upcoming preventive maintenance assets for a recipient.
 */
class PreventiveMaintenanceDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, array<string, mixed>> $overdueItems
     * @param array<int, array<string, mixed>> $dueSoonItems
     */
    public function __construct(
        public ?string $recipientName,
        public array $overdueItems,
        public array $dueSoonItems,
        public string $workspaceUrl
    ) {}

    public function envelope(): Envelope
    {
        $overdueCount = count($this->overdueItems);
        $dueSoonCount = count($this->dueSoonItems);

        return new Envelope(
            subject: "[SMART] Preventive Maintenance Digest ({$overdueCount} Overdue, {$dueSoonCount} Due Soon)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.preventive_maintenance_digest',
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
