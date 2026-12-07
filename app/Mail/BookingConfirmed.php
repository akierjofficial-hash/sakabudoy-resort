<?php

namespace App\Mail;

use App\Support\BookingWindow;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BookingConfirmed extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $bookingReference,
        public string $spaceName,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
    ) {
        $this->startsInManila = $startsAt->setTimezone(BookingWindow::TIMEZONE)->format('F j, Y, g:i A');
        $this->endsInManila = $endsAt->setTimezone(BookingWindow::TIMEZONE)->format('F j, Y, g:i A');

        $this->onConnection('database')->onQueue('booking-mail')->afterCommit();
    }

    public string $startsInManila;

    public string $endsInManila;

    public function envelope(): Envelope
    {
        return new Envelope(subject: "SakaBudoy booking #{$this->bookingReference} confirmed");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booking-confirmed');
    }
}
