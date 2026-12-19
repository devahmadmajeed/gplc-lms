<?php

namespace App\Mail;

use App\Models\Institute;
use App\Support\OfferLetterEmailBackground;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionOfferLetterMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $letter
     */
    public function __construct(
        public array $letter,
        public string $pdfBytes,
        public string $filename,
    ) {}

    public function envelope(): Envelope
    {
        $programme = (string) ($this->letter['programmeName'] ?? 'your programme');

        return new Envelope(
            subject: 'Offer of Admission: '.$programme,
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.admission-offer-letter',
            text: 'mail.admission-offer-letter-text',
            with: [
                'letter' => $this->letter,
                'backgroundUrl' => OfferLetterEmailBackground::publicUrl(Institute::query()->first()),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdfBytes, $this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
