{{--
    En-tête et pied de page communs des PDF (répétés sur chaque page).
    Paramètres : $docTitle, $docNumber, $docNumberLabel (optionnel), $docDate (Carbon), $docDateLabel (optionnel), $docExtra (ligne optionnelle).
--}}
@php
    $frameContact = \App\Models\SiteContact::current();
    $frameLogo    = \App\Models\Invoice::logoDataUri('dark');
    $frameAddress = implode(' · ', array_filter([$frameContact->address_1, $frameContact->address_2, $frameContact->address_3]));
    $frameReach   = implode(' · ', array_filter([$frameContact->phone_1, $frameContact->email]));
@endphp

<div class="hdr">
  <table><tr>
    <td style="width:300px">
      @if($frameLogo)
        <img src="{{ $frameLogo }}" style="height:40px;width:auto" alt="{{ site_name() }}">
      @else
        <span class="brand-text">{{ site_name() }}</span>
      @endif
    </td>
    <td style="width:399px">
      <div class="doc-title">{{ $docTitle }}</div>
      <div class="doc-meta">
        {{ $docNumberLabel ?? __('invoice.number') }} <strong>{{ $docNumber }}</strong><br>
        {{ $docDateLabel ?? '' }} {{ $docDate->format('d/m/Y') }}@if(empty($docDateLabel)) · {{ $docDate->format('H:i') }}@endif
        @if(! empty($docExtra))<br>{{ $docExtra }}@endif
      </div>
    </td>
  </tr></table>
</div>
<div class="hdr-rule"></div>

<div class="ftr">
  <table><tr>
    <td style="width:78%">
      <span class="site">{{ site_name() }}</span>@if($frameAddress) · {{ $frameAddress }}@endif<br>
      @if($frameReach){{ $frameReach }}<br>@endif
      {{ __('invoice.legal', ['site' => site_name()]) }}
    </td>
    <td class="r" style="width:22%">
      {{ $docNumber }}<br>
      {{ __('invoice.page') }} <span class="pagenum"></span>
    </td>
  </tr></table>
</div>
