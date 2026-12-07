<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\InvoicePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail envoyé au client quand sa facture est réglée : reçu de paiement, facture PDF « payée » jointe. */
class InvoicePaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    private function clientLocale(): string
    {
        return $this->invoice->client->locale ?: 'fr';
    }

    private function amount(): string
    {
        return number_format((float) $this->invoice->total, 2, ',', ' ') . ' ' . $this->invoice->currency;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invoice.mail_paid_subject', ['reference' => $this->invoice->reference], $this->clientLocale()));
    }

    public function content(): Content
    {
        $i   = $this->invoice;
        $loc = $this->clientLocale();
        $lt  = $i->linkedTransfer;

        return new Content(
            view: 'emails.operation-notice',
            with: [
                'title'    => __('invoice.mail_paid_title', [], $loc),
                'subtitle' => __('invoice.mail_paid_sub', [], $loc),
                'intro'    => __('invoice.mail_paid_intro', ['amount' => e($this->amount()), 'reference' => e($i->reference)], $loc),
                'accent'   => 'green',
                'name'     => $i->client->name,
                'locale'   => $loc,
                'rows'     => array_values(array_filter([
                    [__('invoice.number', [], $loc), $i->reference, false],
                    [__('invoice.total', [], $loc), $this->amount(), true],
                    [__('invoice.status', [], $loc), __('invoice.paid_stamp', [], $loc), false],
                    $i->paid_at ? [__('invoice.paid_on', [], $loc), $i->paid_at->format('d/m/Y H:i'), false] : null,
                    $lt ? [__('transfer.reference', [], $loc), $lt->reference, false] : null,
                ])),
            ],
        );
    }

    public function attachments(): array
    {
        $invoice = $this->invoice;

        return [
            Attachment::fromData(fn () => InvoicePdf::render($invoice), InvoicePdf::filename($invoice))
                ->withMime('application/pdf'),
        ];
    }
}
