<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Transfer;
use App\Services\OperationPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail envoyé au client quand il émet un virement : ordre enregistré, fonds réservés, avis de virement PDF joint. */
class TransferSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Transfer $transfer) {}

    private function clientLocale(): string
    {
        return $this->transfer->user->locale ?: 'fr';
    }

    private function amount(): string
    {
        return number_format((float) $this->transfer->amount, 2, ',', ' ') . ' ' . $this->transfer->currency;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('transfer.mail_submitted_subject', [
            'reference' => $this->transfer->reference,
            'amount'    => $this->amount(),
        ], $this->clientLocale()));
    }

    public function content(): Content
    {
        $t   = $this->transfer;
        $loc = $this->clientLocale();

        return new Content(
            view: 'emails.operation-notice',
            with: [
                'title'    => __('transfer.mail_submitted_title', [], $loc),
                'subtitle' => __('transfer.mail_submitted_sub', [], $loc),
                'intro'    => __('transfer.mail_submitted_intro', ['name' => e($t->beneficiary_name), 'amount' => e($this->amount())], $loc),
                'accent'   => 'teal',
                'name'     => $t->user->name,
                'locale'   => $loc,
                'rows'     => array_values(array_filter([
                    [__('transfer.reference', [], $loc), $t->reference, false],
                    [__('invoice.amount', [], $loc), '−' . $this->amount(), true],
                    [__('transfer.beneficiary', [], $loc), $t->beneficiary_name, false],
                    $t->beneficiary_iban ? [__('invoice.pay_iban', [], $loc), Invoice::formatIban((string) $t->beneficiary_iban), false] : null,
                    [__('invoice.status', [], $loc), __('transfer.status_' . $t->status, [], $loc), false],
                    [__('transfer.created_at', [], $loc), $t->created_at->format('d/m/Y H:i'), false],
                ])),
            ],
        );
    }

    public function attachments(): array
    {
        $transfer = $this->transfer;

        return [
            Attachment::fromData(fn () => OperationPdf::forTransfer($transfer), OperationPdf::transferFilename($transfer))
                ->withMime('application/pdf'),
        ];
    }
}
