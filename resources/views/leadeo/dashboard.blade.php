@extends('layouts.app', ['title' => 'Tableau de bord'])
@section('content')
<div class="page-head">
  <div>
    <div class="eyebrow">Espace commercial · {{ now()->translatedFormat('l j F') }}</div>
    <h1>Bonjour <em>{{ auth()->user()->firstName() }}</em></h1>
    <p class="subtitle">{{ $perArtisan->count() }} artisan(s), {{ $toVerify->count() }} demande(s) à vérifier, {{ euros($due->sum('amount')) }} de commissions à régler.</p>
  </div>
</div>

<div class="sticky-band">
  <div class="todo">
    <h2>À traiter <em>aujourd’hui</em></h2>
    @php $n = 0; @endphp
    @if ($toVerify->count())
      <a class="todo-item" href="{{ route('leadeo.demandes.index') }}"><span class="n">{{ ++$n }}</span><span><b>Vérifier {{ $toVerify->count() }} demande(s)</b><small>La plus ancienne : {{ $toVerify->last()->created_at->diffForHumans() }}</small></span></a>
    @endif
    @foreach ($stuck->take(3 - $n) as $lead)
      <a class="todo-item" href="{{ route('dossier.show', $lead) }}"><span class="n">{{ ++$n }}</span><span><b>Relancer {{ $lead->artisan?->name }}</b><small>{{ $lead->client_name }} · {{ \App\Models\Lead::statusLabel($lead->status) }} depuis {{ $lead->daysInStatus() }} j</small></span></a>
    @endforeach
    @foreach ($due->whereNull('invoice_path')->take(max(0, 3 - $n)) as $c)
      <a class="todo-item" href="{{ route('leadeo.commissions.index') }}"><span class="n">{{ ++$n }}</span><span><b>Déposer la facture de {{ $c->artisan->name }}</b><small>{{ $c->lead->client_name }} · {{ euros($c->amount) }}</small></span></a>
    @endforeach
    @if ($n === 0) <span class="todo-empty">Rien d’urgent. Tout est à jour.</span> @endif
  </div>
</div>

<div class="grid g3">
  <div class="card kpi"><div class="label">Demandes à vérifier</div><div class="value">{{ $toVerify->count() }}</div><div class="hint">{{ $toVerify->where('created_at', '>=', today())->count() }} arrivée(s) aujourd’hui</div></div>
  <div class="card kpi"><div class="label">Signé en {{ now()->year }}</div><div class="value">{{ keuros($signedYear) }}</div><div class="hint">HT, tous artisans</div></div>
  <div class="card kpi"><div class="label">Commissions à régler</div><div class="value">{{ euros($due->sum('amount')) }}</div><div class="hint">{{ $due->count() }} affaire(s) · prévisionnel {{ euros($forecast) }}</div></div>
</div>

<div class="grid g-main">
  <section class="card">
    <div class="card-head"><div><div class="eyebrow">Avant transmission à l’artisan</div><h2>Demandes à <em>vérifier</em></h2></div><a class="btn-link" href="{{ route('leadeo.demandes.index') }}">Tout voir</a></div>
    <table class="table">
      @forelse ($toVerify->take(6) as $lead)
        <tr>
          <td><b>{{ $lead->client_name }}</b><div class="small muted">{{ $lead->project_type ?: 'Projet à préciser' }}@if($lead->city) · {{ $lead->city }}@endif</div></td>
          <td class="small">{{ $lead->artisan?->name ?? 'Artisan à choisir' }}<div class="muted">{{ \App\Models\Lead::SOURCES[$lead->source] ?? $lead->source }} · {{ $lead->created_at->diffForHumans() }}</div></td>
          <td class="num"><a class="btn btn-dark btn-sm" href="{{ route('leadeo.demandes.index', ['id' => $lead->id]) }}">Vérifier</a></td>
        </tr>
      @empty
        <tr><td class="empty">Aucune demande en attente.</td></tr>
      @endforelse
    </table>
  </section>

  <section class="card gold">
    <div class="card-head"><div><div class="eyebrow">{{ now()->translatedFormat('F Y') }}</div><h2>Mes <em>commissions</em></h2></div><a class="btn-link" href="{{ route('leadeo.commissions.index') }}">Détail</a></div>
    <table class="table">
      <tr><th>Artisan</th><th class="num">À régler</th><th class="num">Réglé {{ now()->year }}</th></tr>
      @foreach ($perArtisan as $row)
        <tr><td>{{ $row['artisan']->name }}</td><td class="num strong" style="color:var(--brick)">{{ $row['due'] ? euros($row['due']) : '—' }}</td><td class="num">{{ $row['paid'] ? euros($row['paid']) : '—' }}</td></tr>
      @endforeach
    </table>
  </section>
</div>

<section class="card">
  <div class="card-head"><div><div class="eyebrow">Vue d’ensemble</div><h2>Mes <em>artisans</em></h2></div></div>
  <table class="table">
    <tr><th>Artisan</th><th>Statut</th><th class="num">Prospects en cours</th><th class="num">Devis envoyés</th><th class="num">Signé {{ now()->year }}</th><th class="num">À régler</th><th></th></tr>
    @forelse ($perArtisan as $row)
      <tr>
        <td><span class="tag-art"><i>{{ $row['artisan']->initials() }}</i>{{ $row['artisan']->name }}</span></td>
        <td><span class="badge {{ $row['artisan']->status === 'actif' ? 'ok' : 'gold' }}">{{ \App\Models\Artisan::STATUSES[$row['artisan']->status] }}</span></td>
        <td class="num">{{ $row['open'] }}</td><td class="num">{{ $row['quotes'] }}</td><td class="num">{{ keuros($row['signed']) }}</td><td class="num">{{ $row['due'] ? euros($row['due']) : '—' }}</td>
        <td class="num"><a class="btn btn-sm" href="{{ route('leadeo.artisans.show', $row['artisan']) }}">Piloter</a></td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">Aucun artisan pour l’instant.</td></tr>
    @endforelse
  </table>
</section>
@endsection
