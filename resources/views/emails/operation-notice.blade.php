{{--
    E-mail générique d'opération (virement émis, facture payée…), toujours accompagné du PDF de l'opération.
    Paramètres : $title, $subtitle, $intro (HTML de confiance, issu des fichiers lang), $rows [[libellé, valeur]], $accent, $name, $locale.
--}}
<x-email-layout
    :title="$title"
    :subtitle="$subtitle"
    :accent="$accent"
    :locale="$locale"
>

  <p class="greeting">{{ __('invoice.greeting', ['name' => $name], $locale) }}</p>

  <p class="body-text">{!! $intro !!}</p>

  <div class="panel">
    @foreach($rows as [$label, $value, $strong])
    <div class="panel-row">
      <span class="panel-lbl">{{ $label }}</span>
      <span class="panel-val{{ $strong ? ' accent' : '' }}">{{ $value }}</span>
    </div>
    @endforeach
  </div>

  <p class="body-text">{{ __('invoice.pdf_attached', [], $locale) }}</p>

  <p class="closing">
    {{ __('invoice.closing', [], $locale) }}<br>
    <strong>{{ __('invoice.team', ['site' => site_name()], $locale) }}</strong>
  </p>

</x-email-layout>
