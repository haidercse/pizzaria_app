<?php

namespace App\Mail;

use App\Models\EmployeeAvailability;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ShiftChangedMail extends Mailable
{
    public bool $isNew;
    public Carbon $date;

    /**
     * $old / $new = ['start' => 'H:i', 'end' => 'H:i', 'place' => ?string]; $old null hole notun shift.
     */
    public function __construct(
        public EmployeeAvailability $shift,
        public ?array $old,
        public array $new,
        public string $link,
    ) {
        $this->isNew = $old === null;
        $this->date = Carbon::parse($shift->date);
    }

    public function envelope(): Envelope
    {
        $day = $this->date->format('D, d M');

        return new Envelope(
            subject: $this->isNew ? "New shift assigned – {$day}" : "Your shift has been changed – {$day}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.shift-changed');
    }
}
