@extends('layouts.app', ['title' => 'Accueil'])
@section('content')
<div class="page-head">
  <div>
    <div class="eyebrow">Espace artisan · {{ $artisan->name }}</div>
    <h1>Bonjour <em>{{ auth()->user()->firstName() }}</em></h1>
    <p class="subtitle">{{ now()->translatedFormat('l j F') }}</p>
  </div>
</div>

<div class="sticky-band">
  <div class="todo">
    <h2>À faire <em>aujourd’hui</em></h2>
    @forelse ($todo->values() as $i => $lead)
      <a class="todo-item" href="{{ route('dossier.show', $lead) }}"><span class="n">{{ $i + 1 }}</span><span><b>{{ match ($lead->status) { 'nouveau' => 'Appeler', 'contacte', 'visite' => 'Planifier la visite', 'devis_a_faire' => 'Envoyer le devis', 'devis_envoye' => 'Relancer', default => 'Voir' } }} {{ $lead->client_name }}</b><small>{{ $lead->project_type }} · {{ $lead->daysInStatus() === 0 ? 'aujourd’hui' : 'depuis '.$lead->daysInStatus().' j' }}</small></span></a>
    @empty
      <span class="todo-empty">Tout est à jour. Bravo.</span>
    @endforelse
  </div>
</div>

<div class="grid g4">
  <a class="card kpi" style="text-decoration:none" href="{{ route('espace.prospects') }}"><div class="label">Nouvelles demandes</div><div class="value">{{ $counts['nouveaux'] }}</div><div class="hint">à contacter</div></a>
  <div class="card kpi"><div class="label">Projets à chiffrer</div><div class="value">{{ $counts['a_chiffrer'] }}</div></div>
  <div class="card kpi"><div class="label">Devis envoyés</div><div class="value">{{ $counts['devis'] }}</div><div class="hint">en attente de signature</div></div>
  <div class="card kpi"><div class="label">Signés ce mois-ci</div><div class="value">{{ $counts['signes'] }}</div></div>
</div>

<div class="grid g2">
  <section class="card">
    <div class="card-head">
      <div><div class="eyebrow">Performances</div><h2>Chiffre d’affaires <em>signé</em></h2></div>
      <div class="filters">
        @foreach (['mois' => 'Ce mois', '12mois' => '12 derniers mois', 'debut' => 'Depuis le début'] as $k => $v)
          <a class="pill {{ $period === $k ? 'on' : '' }}" style="padding:6px 12px;font-size:13px" href="{{ route('espace.accueil', ['periode' => $k]) }}">{{ $v }}</a>
        @endforeach
      </div>
    </div>
    <div class="value" style="font-family:var(--serif);font-size:32px;font-weight:600">{{ euros($totalSigned) }} <span class="small muted" style="font-family:var(--sans)">HT</span></div>
    @php $max = max(1, max(array_column($months, 'value') ?: [0])); $shown = array_slice($months, -18, null, true); @endphp
    <div class="bars" role="img" aria-label="Chiffre d’affaires signé par mois">
      @foreach ($shown as $m)
        <div class="bar" title="{{ $m['label'] }} : {{ euros($m['value']) }}"><div style="height:{{ max(3, round($m['value'] / $max * 150)) }}px;{{ $m['value'] ? '' : 'opacity:.25' }}"></div><span>{{ $m['label'] }}</span></div>
      @endforeach
    </div>
  </section>

  <section class="card">
    <div class="card-head"><div><div class="eyebrow">Visite faite ou devis demandé</div><h2>Projets à <em>chiffrer</em></h2></div></div>
    <table class="table">
      @forelse ($toQuote as $l)
        <tr><td><a href="{{ route('dossier.show', $l) }}"><b>{{ $l->client_name }}</b></a><div class="small muted">{{ $l->project_type }}@if($l->city) · {{ $l->city }}@endif</div></td>
          <td class="num">@if($l->daysInStatus() >= 2)<span class="badge danger">En retard · {{ $l->daysInStatus() }} j</span>@else<span class="badge">À faire sous 48 h</span>@endif</td>
          <td class="num"><a class="btn btn-sm btn-dark" href="{{ route('dossier.show', $l) }}#devis">Chiffrer</a></td></tr>
      @empty
        <tr><td class="empty">Aucun devis en attente.</td></tr>
      @endforelse
    </table>
  </section>
</div>

<section class="card gold">
  <div class="card-head"><div><div class="eyebrow">Relevé {{ now()->translatedFormat('F Y') }}</div><h2>Commissions <em>LEADEO</em></h2></div></div>
  <div class="grid g3" style="margin-bottom:14px">
    <div><div class="small muted">À régler</div><div style="font-family:var(--serif);font-size:28px;color:var(--brick)">{{ euros($dueCommissions->sum('amount')) }}</div></div>
    <div><div class="small muted">En attente d’acompte</div><div style="font-family:var(--serif);font-size:28px">{{ euros($forecastCommissions->filter(fn ($c) => $c->lead->isSigned())->sum('amount')) }}</div></div>
    <div><div class="small muted">Réglées en {{ now()->year }}</div><div style="font-family:var(--serif);font-size:28px">{{ euros($paidYear) }}</div></div>
  </div>
  <table class="table">
    <tr><th>Chantier</th><th class="num">Calcul</th><th class="num">Commission</th><th>Statut</th><th>Facture</th></tr>
    @forelse ($dueCommissions->concat($forecastCommissions->filter(fn ($c) => $c->lead->isSigned())) as $c)
      <tr>
        <td><a href="{{ route('dossier.show', $c->lead) }}"><b>{{ $c->lead->client_name }}</b></a><div class="small muted">{{ $c->lead->project_type }}</div></td>
        <td class="num small">{{ euros($c->base_ht) }} HT × {{ pct($c->rate) }}</td>
        <td class="num strong">{{ euros($c->amount, true) }}</td>
        <td><span class="badge {{ $c->status === 'a_regler' ? 'danger' : '' }}">{{ $c->status === 'a_regler' ? 'À régler' : 'Acompte attendu' }}</span></td>
        <td>@if($c->invoice_path)<a class="btn btn-sm" href="{{ route('commission.invoice', $c) }}">@include('partials.icon', ['name' => 'download', 's' => 14]) Facture</a>@else<span class="muted small">—</span>@endif</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Aucune commission en cours.</td></tr>
    @endforelse
  </table>
</section>
@endsection
