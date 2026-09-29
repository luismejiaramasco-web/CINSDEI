<?php

namespace App\Mail;

use App\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Attachment;

class QuotationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Quotation $quotation;
    public string $subjectText;
    public string $templateText;
    protected $pdfData;
    protected string $pdfName;
    protected array $extraAttachments;

    /**
     * Create a new message instance.
     */
    public function __construct(Quotation $quotation, string $subjectText, string $templateText, $pdfData, string $pdfName, array $extraAttachments = [])
    {
        $this->quotation = $quotation;
        $this->subjectText = $subjectText;
        $this->templateText = $templateText;
        $this->pdfData = $pdfData;
        $this->pdfName = $pdfName;
        $this->extraAttachments = $extraAttachments;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectText,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.quotation',
            with: [
                'templateText' => nl2br(e($this->templateText))
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $attachments = [
            Attachment::fromData(fn () => $this->pdfData, $this->pdfName)
                ->withMime('application/pdf'),
        ];

        foreach ($this->extraAttachments as $file) {
            $attachments[] = Attachment::fromPath($file->getRealPath())
                                ->as($file->getClientOriginalName())
                                ->withMime($file->getClientMimeType());
        }

        return $attachments;
    }
}
