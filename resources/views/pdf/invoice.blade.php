@php
    $client    = $invoice->client;
    $contact   = \App\Models\SiteContact::current();
    $iban      = $invoice->paymentIban();
    $bic       = $invoice->paymentBic();
    $lt        = $invoice->linkedTransfer;
    $fmt       = fn ($n) => number_format((float) $n, 2, ',', ' ') . ' ' . $invoice->currency;
    $fromLines = array_filter([$contact->address_1, $contact->address_2, $contact->address_3, $contact->phone_1, $contact->email]);
    $paid      = $invoice->isPaid();

    // Tampon de statut : payée (vert), annulée (rouge), à régler (ambre).
    [$stampTone, $stampText] = match (true) {
        $paid                    => ['ok', __('invoice.paid_stamp')],
        $invoice->isCancelled()  => ['bad', __('app.invoice_status_cancelled')],
        default                  => ['wait', __('invoice.amount_due')],
    };
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $invoice->reference }}</title>
@include('pdf.partials.frame-styles')
</head>
<body>

  @include('pdf.partials.frame-header', [
      'docTitle'     => __('invoice.title'),
      'docNumber'    => $invoice->reference,
      'docDate'      => $invoice->issue_date ?? $invoice->created_at,
      'docDateLabel' => __('invoice.issued'),
      'docExtra'     => $paid && $invoice->paid_at
          ? __('invoice.paid_on') . ' ' . $invoice->paid_at->format('d/m/Y')
          : ($invoice->due_date ? __('invoice.due') . ' ' . $invoice->due_date->format('d/m/Y') : null),
  ])

  {{-- Montant et statut --}}
  <table class="hero"><tr>
    <td style="width:68%">
      <div class="lbl">{{ $paid ? __('invoice.total') : __('invoice.amount_due') }}</div>
      <div class="amount tone-{{ $paid ? 'ok' : 'neutral' }}">{{ $fmt($invoice->total) }}</div>
      @if($invoice->displayDescription())<div class="kind">{{ $invoice->displayDescription() }}</div>@endif
    </td>
    <td class="r" style="width:32%">
      <span class="stamp tone-{{ $stampTone }}">{{ $stampText }}</span>
    </td>
  </tr></table>

  {{-- Émetteur / client --}}
  <table class="parties"><tr>
    <td class="card">
      <div class="lbl">{{ site_name() }}</div>
      @foreach($fromLines as $line)<span class="muted">{{ $line }}</span><br>@endforeach
    </td>
    <td class="gap"></td>
    <td class="card">
      <div class="lbl">{{ __('invoice.bill_to') }}</div>
      <span class="name">{{ $client->name }}</span><br>
      @if($client->address)<span class="muted">{{ $client->address }}</span><br>@endif
      <span class="muted">{{ $client->email }}</span>@if($client->phone)<br><span class="muted">{{ $client->phone }}</span>@endif
    </td>
  </tr></table>

  {{-- Lignes --}}
  <div class="sect">
    <table class="items">
      <thead><tr>
        <th>{{ __('invoice.description') }}</th>
        <th class="r" style="width:40px">{{ __('invoice.qty') }}</th>
        <th class="r" style="width:96px">{{ __('invoice.unit_price') }}</th>
        <th class="r" style="width:104px">{{ __('invoice.amount') }}</th>
      </tr></thead>
      <tbody>
      @foreach(array_values($invoice->items ?? []) as $i => $item)
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
          <td>{{ $invoice->itemDescription($item) }}</td>
          <td class="r">{{ rtrim(rtrim(number_format((float) $item['quantity'], 2, ',', ''), '0'), ',') }}</td>
          <td class="r">{{ $fmt($item['unit_price']) }}</td>
          <td class="r">{{ $fmt($item['total']) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>

    <table class="totals">
      <tr><td>{{ __('invoice.subtotal') }}</td><td class="r">{{ $fmt($invoice->subtotal) }}</td></tr>
      @if($invoice->tax_rate > 0)<tr><td>{{ __('invoice.tax') }} ({{ rtrim(rtrim(number_format($invoice->tax_rate, 2, ',', ''), '0'), ',') }} %)</td><td class="r">{{ $fmt($invoice->tax_amount) }}</td></tr>@endif
      <tr class="grand"><td>{{ __('invoice.total') }}</td><td class="r">{{ $fmt($invoice->total) }}</td></tr>
    </table>
  </div>

  {{-- Virement concerné --}}
  @if($lt)
  <div class="sect">
    <div class="sect-title">{{ __('transfer.detail_title') }}</div>
    <table class="kv">
      <tr><td class="k">{{ __('transfer.reference') }}</td><td class="v strong">{{ $lt->reference }}</td></tr>
      <tr><td class="k">{{ __('transfer.type') }}</td><td class="v">{{ $lt->typeLabel() }}</td></tr>
      <tr><td class="k">{{ __('transfer.beneficiary') }}</td><td class="v">{{ $lt->beneficiary_name }}</td></tr>
      @if($lt->beneficiary_iban)<tr><td class="k">{{ __('invoice.pay_iban') }}</td><td class="v mono">{{ \App\Models\Invoice::formatIban((string) $lt->beneficiary_iban) }}</td></tr>@endif
      <tr><td class="k">{{ __('invoice.amount') }}</td><td class="v">{{ number_format((float) $lt->amount, 2, ',', ' ') }} {{ $lt->currency }}</td></tr>
    </table>
  </div>
  @endif

  {{-- Règlement : coordonnées de paiement tant que la facture est à régler, confirmation une fois payée --}}
  @if($paid)
  <div class="sect">
    <div class="sect-title">{{ __('invoice.mail_paid_sub') }}</div>
    <div class="box">
      <table class="kv">
        <tr><td class="k">{{ __('invoice.status') }}</td><td class="v strong tone-ok">{{ __('invoice.paid_stamp') }}</td></tr>
        @if($invoice->paid_at)<tr><td class="k">{{ __('invoice.paid_on') }}</td><td class="v strong">{{ $invoice->paid_at->format('d/m/Y H:i') }}</td></tr>@endif
        <tr><td class="k">{{ __('invoice.total') }}</td><td class="v strong">{{ $fmt($invoice->total) }}</td></tr>
      </table>
    </div>
  </div>
  @elseif($iban !== '' && ! $invoice->isCancelled())
  <div class="sect">
    <div class="sect-title">{{ __('invoice.pay_title') }}</div>
    <div class="box">
      <table class="kv">
        <tr><td class="k">{{ __('transfer.type') }}</td><td class="v strong">{{ $invoice->paymentTypeLabel() }}</td></tr>
        <tr><td class="k">{{ __('invoice.pay_holder') }}</td><td class="v strong">{{ $invoice->paymentHolder() }}</td></tr>
        <tr><td class="k">{{ __('invoice.pay_iban') }}</td><td class="v strong mono">{{ \App\Models\Invoice::formatIban($iban) }}</td></tr>
        @if($bic !== '')<tr><td class="k">{{ __('invoice.pay_bic') }}</td><td class="v mono">{{ $bic }}</td></tr>@endif
        <tr><td class="k">{{ __('invoice.pay_reference') }}</td><td class="v strong">{{ $invoice->reference }}@if($lt) · {{ $lt->reference }}@endif</td></tr>
      </table>
    </div>
    <div class="hint">{{ __('invoice.pay_hint') }}</div>
  </div>
  @endif

  @if($invoice->displayNote())<div class="hint" style="margin-top:16px">{{ $invoice->displayNote() }}</div>@endif

</body>
</html>
