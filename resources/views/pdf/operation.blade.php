@php
    $contact      = \App\Models\SiteContact::current();
    $cur          = $doc['currency'];
    $fmt          = fn ($n) => number_format((float) $n, 2, ',', ' ') . ' ' . $cur;
    $client       = $doc['client'];
    $contactLines = array_filter([$contact->address_1, $contact->address_2, $contact->address_3, $contact->phone_1, $contact->email]);
    $tone         = $doc['tone'] ?? 'neutral';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $doc['number'] }}</title>
@include('pdf.partials.frame-styles')
</head>
<body>

  @include('pdf.partials.frame-header', [
      'docTitle'  => $doc['title'] ?? __('invoice.title'),
      'docNumber'      => $doc['number'],
      'docNumberLabel' => __('transfer.reference'),
      'docDate'   => $doc['date'],
  ])

  {{-- Montant et statut --}}
  <table class="hero"><tr>
    <td style="width:68%">
      <div class="lbl">{{ __('invoice.amount') }}</div>
      <div class="amount tone-{{ $tone }}">{{ $doc['sign'] }}{{ $fmt($doc['total']) }}</div>
      <div class="kind">{{ $doc['kind'] }}@if(! empty($doc['lines'][0]['description']) && str_contains($doc['lines'][0]['description'], ' — ')) — {{ trim(explode(' — ', $doc['lines'][0]['description'], 2)[1]) }}@endif</div>
    </td>
    <td class="r" style="width:32%">
      <span class="stamp tone-{{ $tone }}">{{ $doc['badge'] }}</span>
    </td>
  </tr></table>

  {{-- Émetteur / titulaire --}}
  <table class="parties"><tr>
    <td class="card">
      <div class="lbl">{{ site_name() }}</div>
      @foreach($contactLines as $line)<span class="muted">{{ $line }}</span><br>@endforeach
    </td>
    <td class="gap"></td>
    <td class="card">
      <div class="lbl">{{ __('invoice.account_holder') }}</div>
      <span class="name">{{ $client->name }}</span><br>
      @if($client->address)<span class="muted">{{ $client->address }}</span><br>@endif
      <span class="muted">{{ $client->email }}</span>@if($client->phone)<br><span class="muted">{{ $client->phone }}</span>@endif
    </td>
  </tr></table>

  {{-- Ligne de l'opération --}}
  <div class="sect">
    <table class="items">
      <thead><tr>
        <th>{{ __('invoice.description') }}</th>
        <th class="r" style="width:40px">{{ __('invoice.qty') }}</th>
        <th class="r" style="width:96px">{{ __('invoice.unit_price') }}</th>
        <th class="r" style="width:104px">{{ __('invoice.amount') }}</th>
      </tr></thead>
      <tbody>
      @foreach($doc['lines'] as $i => $line)
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
          <td>{{ $line['description'] }}</td>
          <td class="r">{{ $line['quantity'] }}</td>
          <td class="r">{{ $fmt($line['unit']) }}</td>
          <td class="r">{{ $fmt($line['total']) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <table class="totals">
      <tr class="grand"><td>{{ __('invoice.total') }}</td><td class="r">{{ $doc['sign'] }}{{ $fmt($doc['total']) }}</td></tr>
    </table>
  </div>

  {{-- Détails --}}
  <div class="sect">
    <div class="sect-title">{{ __('transfer.details') }}</div>
    <table class="kv">
      @foreach($doc['rows'] as [$label, $value])
      <tr><td class="k">{{ $label }}</td><td class="v">{{ $value }}</td></tr>
      @endforeach
    </table>
  </div>

  {{-- Compte --}}
  @if(! empty($doc['account']))
  <div class="sect">
    <div class="sect-title">{{ __('invoice.account_holder') }} — {{ $client->name }}</div>
    <div class="box">
      <table class="kv">
        @foreach($doc['account'] as [$label, $value])
        <tr><td class="k">{{ $label }}</td><td class="v strong">{{ $value }}</td></tr>
        @endforeach
      </table>
    </div>
  </div>
  @endif

</body>
</html>
