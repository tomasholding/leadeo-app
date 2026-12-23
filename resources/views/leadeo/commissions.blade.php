@extends('layouts.app', ['title' => 'Commissions'])
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Tous les artisans</div><h1>Mes <em>commissions</em></h1><p class="subtitle">Une affaire passe « à régler » dès que le client indique avoir versé son 1er acompte.</p></div>
  <form method="GET" class="actions">
    <select class="input" name="artisan" onchange="this.form.submit()" aria-label="Artisan" style="width:auto"><option value="">Tous les artisans</option>@foreach ($artisans as $a)<option value="{{ $a->id }}" @selected($artisanId === $a->id)>{{ $a->name }}</option>@endforeach</select>
  </form>
</div>

<div class="sticky-band">
  <div class="grid g3">
    <div class="card kpi"><div class="label">Prévisionnel</div><div class="value">{{ euros($forecast->sum('amount')) }}</div><div class="hint">{{ $forecast->count() }} affaire(s)</div></div>
    <div class="card kpi" style="border-color:var(--brick)"><div class="label">À régler</div><div class="value" style="color:var(--brick)">{{ euros($due->sum('amount')) }}</div><div class="hint">{{ $due->count() }} affaire(s)</div></div>
    <div class="card kpi"><div class="label">Archives {{ $year }}</div><div class="value">{{ euros($archives->sum('amount')) }}</div><div class="hint">réglé</div></div>
  </div>
</div>

<section class="card">
  <div class="card-head"><div><div class="eyebrow">Facture en cours</div><h2>À <em>régler</em></h2></div></div>
  <table class="table">
    <tr><th>Client</th><th>Artisan</th><th class="num">Calcul</th><th class="num">Commission</th><th>Acompte</th><th>Facture</th><th></th></tr>
    @forelse ($due as $c)
      <tr>
        <td><a href="{{ route('dossier.show', $c->lead) }}"><b>{{ $c->lead->client_name }}</b></a><div class="small muted">{{ $c->lead->reference }}</div></td>
        <td>{{ $c->artisan->name }}</td>
        <td class="num small">{{ euros($c->base_ht) }} × {{ pct($c->rate) }}</td>
        <td class="num strong">{{ euros($c->amount, true) }}</td>
        <td class="small">{{ $c->due_at?->format('d/m/Y') }}</td>
        <td>
          @if ($c->invoice_path)
            <a class="btn btn-sm" href="{{ route('commission.invoice', $c) }}">@include('partials.icon', ['name' => 'file', 's' => 14]) {{ $c->invoice_number ?: 'PDF' }}</a>
          @else
            <form method="POST" enctype="multipart/form-data" action="{{ route('leadeo.commissions.invoice', $c) }}" class="actions">
              @csrf
              <input class="input" type="file" name="invoice" accept="application/pdf" required aria-label="Facture PDF" style="width:200px;padding:6px">
              <input class="input" name="invoice_number" placeholder="N°" aria-label="Numéro de facture" style="width:80px;padding:6px">
              <button class="btn btn-sm" type="submit">Déposer</button>
            </form>
          @endif
        </td>
        <td class="num"><form method="POST" action="{{ route('leadeo.commissions.paid', $c) }}">@csrf<button class="btn btn-sm btn-dark" type="submit">Marquer réglée</button></form></td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">Rien à régler.</td></tr>
    @endforelse
  </table>
</section>

<section class="card">
  <div class="card-head"><div><div class="eyebrow">Devis envoyés, ou signés sans 1er acompte</div><h2><em>Prévisionnel</em></h2></div></div>
  <table class="table">
    <tr><th>Client</th><th>Artisan</th><th>Étape</th><th>Paiements</th><th class="num">Calcul</th><th class="num">Commission</th></tr>
    @forelse ($forecast as $c)
      <tr>
        <td><a href="{{ route('dossier.show', $c->lead) }}"><b>{{ $c->lead->client_name }}</b></a></td>
        <td>{{ $c->artisan->name }}</td>
        <td><span class="badge {{ $c->lead->isSigned() ? 'ok' : '' }}">{{ \App\Models\Lead::statusLabel($c->lead->status) }}</span></td>
        <td class="small">{{ $c->lead->payments()->count() ? $c->lead->payments()->whereNotNull('declared_at')->count().'/'.$c->lead->payments()->count().' versé(s)' : '—' }}</td>
        <td class="num small">{{ euros($c->base_ht) }} × {{ pct($c->rate) }}</td>
        <td class="num strong">{{ euros($c->amount, true) }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">Aucun devis en cours.</td></tr>
    @endforelse
  </table>
</section>

<section class="card">
  <div class="card-head"><div><div class="eyebrow">Payé, encaissé</div><h2><em>Archives</em> {{ $year }}</h2></div>
    <form method="GET" class="actions"><input type="hidden" name="artisan" value="{{ $artisanId }}"><select class="input" name="annee" onchange="this.form.submit()" aria-label="Année" style="width:auto">@for ($y = now()->year; $y >= now()->year - 4; $y--)<option @selected($year === $y)>{{ $y }}</option>@endfor</select></form>
  </div>
  <table class="table">
    <tr><th>Client</th><th>Artisan</th><th class="num">Commission</th><th>Réglée le</th><th>Facture</th></tr>
    @forelse ($archives as $c)
      <tr><td>{{ $c->lead->client_name }}</td><td>{{ $c->artisan->name }}</td><td class="num">{{ euros($c->amount, true) }}</td><td>{{ $c->paid_at?->format('d/m/Y') }}</td><td>@if($c->invoice_path)<a href="{{ route('commission.invoice', $c) }}">{{ $c->invoice_number ?: 'PDF' }}</a>@else — @endif</td></tr>
    @empty
      <tr><td colspan="5" class="empty">Rien d’archivé pour {{ $year }}.</td></tr>
    @endforelse
  </table>
</section>
@endsection
