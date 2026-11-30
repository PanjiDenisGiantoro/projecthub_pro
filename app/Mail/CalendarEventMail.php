<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Email untuk event kalender: undangan, perubahan jadwal, pembatalan, dan pengingat.
 * Data dikirim sebagai skalar (bukan model) supaya tetap aman di-queue walau event sudah dihapus.
 */
class CalendarEventMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 30;

    public function __construct(
        public string $subjectLine,
        public string $heading,
        public string $recipientName,
        public string $intro,
        public array $event,
    ) {}

    public function build()
    {
        return $this->subject('[Flovig] ' . $this->subjectLine)
            ->view('emails.calendar-event')
            ->with([
                'heading'       => $this->heading,
                'recipientName' => $this->recipientName,
                'intro'         => $this->intro,
                'event'         => $this->event,
            ]);
    }
}
