@extends('layouts.app', ['title' => $artisan->name])
@section('content')
<div class="crumbs"><a href="{{ route('leadeo.artisans.index') }}">Artisans</a><span class="here">{{ $artisan->name }}</span></div>
<div class="page-head">
  <div>
    <div class="eyebrow">Pilotage artisan · {{ \App\Models\Artisan::STATUSES[$artisan->status] }}</div>
    <h1>{{ $artisan->name }}</h1>
    <p class="subtitle">{{ $artisan->trades }}@if($artisan->city) · {{ $artisan->city }}@endif · suivi par {{ $artisan->team->pluck('name')->implode(' et ') ?: 'personne' }}</p>
  </div>
  <div class="actions">
    <a class="btn" href="{{ route('leadeo.prospects', ['artisan' => $artisan->id]) }}">Ses prospects</a>
    @if (auth()->user()->isAdmin())<a class="btn" href="{{ route('leadeo.artisans.edit', $artisan) }}">Modifier la fiche</a>@endif
    <a class="btn btn-primary" href="{{ route('leadeo.demandes.index', ['artisan' => $artisan->id]) }}">Ses demandes</a>
  </div>
</div>

<div class="grid g4">
  <div class="card kpi"><div class="label">Prospects en cours</div><div class="value">{{ $openCount }}</div></div>
  <div class="card kpi"><div class="label">Signé en {{ now()->year }}</div><div class="value">{{ keuros($signedYear) }}</div><div class="hint">HT</div></div>
  <div class="card kpi"><div class="label">Commissions à régler</div><div class="value">{{ euros($dueAmount) }}</div></div>
  <div class="card kpi"><div class="label">Contrat</div><div class="value" style="font-size:24px">{{ pct($artisan->rate_new) }} / {{ pct($artisan->rate_followup) }}</div><div class="hint">Décennale : {{ \App\Models\Artisan::DECENNALE[$artisan->decennale_status] }}@if($artisan->decennale_until) · jusqu’au {{ $artisan->decennale_until->format('d/m/Y') }}@endif</div></div>
</div>

<section class="card">
  <div class="card-head"><div><div class="eyebrow">Ce que l’artisan voit dans « Prospects »</div><h2>Son <em>pipeline</em></h2></div></div>
  <div class="steps">@foreach (\App\Models\Lead::PIPELINE as $k => $label)<div class="step"><small>{{ $label }}</small><b style="font-family:var(--serif);font-size:24px">{{ $pipeline[$k] }}</b></div>@endforeach</div>
</section>

<div class="grid g2">
  <section class="card">
    <div class="card-head"><div><div class="eyebrow">À surveiller</div><h2>Prospects qui <em>bloquent</em></h2></div></div>
    <table class="table">
      @forelse ($stuck as $l)
        <tr><td><a href="{{ route('dossier.show', $l) }}"><b>{{ $l->client_name }}</b></a><div class="small muted">{{ \App\Models\Lead::statusLabel($l->status) }} depuis {{ $l->daysInStatus() }} j</div></td>
        <td class="num">@if($artisan->director_phone)<a class="btn btn-sm" href="tel:{{ $artisan->director_phone }}">Appeler {{ \Illuminate\Support\Str::before($artisan->director_name ?? 'l’artisan', ' ') }}</a>@endif</td></tr>
      @empty
        <tr><td class="empty">Rien ne bloque.</td></tr>
      @endforelse
    </table>
  </section>
  <section class="card gold">
    <div class="card-head"><div><div class="eyebrow">{{ $artisan->name }}</div><h2>Ses <em>commissions</em></h2></div><a class="btn-link" href="{{ route('leadeo.commissions.index', ['artisan' => $artisan->id]) }}">Tout voir</a></div>
    <table class="table">
      @forelse ($commissions as $c)
        <tr><td><b>{{ $c->lead->client_name }}</b><div class="small muted">{{ euros($c->base_ht) }} × {{ pct($c->rate) }}</div></td><td class="num strong">{{ euros($c->amount, true) }}</td><td class="num"><span class="badge {{ $c->status === 'a_regler' ? 'danger' : ($c->status === 'regle' ? 'ok' : '') }}">{{ \App\Models\Commission::STATUSES[$c->status] }}</span></td></tr>
      @empty
        <tr><td class="empty">Pas encore de commission.</td></tr>
      @endforelse
    </table>
  </section>
</div>

<div class="grid g2">
  <section class="card">
    <div class="card-head"><h2>Lancement</h2><span class="badge">{{ $artisan->launchDone() }}/{{ count(\App\Models\Artisan::LAUNCH_STEPS) }}</span></div>
    <form method="POST" action="{{ route('leadeo.artisans.launch', $artisan) }}">
      @csrf
      @foreach (\App\Models\Artisan::LAUNCH_STEPS as $k => $label)
        <label class="check" style="margin:6px 0"><input type="checkbox" name="steps[]" value="{{ $k }}" @checked(in_array($k, $artisan->launch_steps ?? []))> {{ $label }}@if($k === 'shooting' && $artisan->shooting_at) <span class="muted small">· prévu le {{ $artisan->shooting_at->format('d/m/Y') }}</span>@endif</label>
      @endforeach
      <button class="btn btn-sm" type="submit" style="margin-top:8px">Enregistrer</button>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Accès et formulaire</h2></div>
    @if (auth()->user()->isAdmin())
      @foreach ($artisan->users as $acc)
        <form method="POST" action="{{ route('leadeo.artisans.access.update', [$artisan, $acc]) }}" class="form-grid" style="margin-bottom:8px">
          @csrf @method('PUT')
          <label class="f">Nom<input class="input" name="name" value="{{ $acc->name }}" required></label>
          <label class="f">E-mail de connexion<input class="input" type="email" name="email" value="{{ $acc->email }}" required></label>
          <div class="full actions">
            <label class="small"><input type="checkbox" name="active" value="1" @checked($acc->active)> Compte actif</label>
            <button class="btn btn-sm" type="submit">Enregistrer</button>
            <button class="btn btn-sm" type="submit" form="reset-{{ $acc->id }}">Nouveau mot de passe provisoire</button>
          </div>
        </form>
        <form id="reset-{{ $acc->id }}" method="POST" action="{{ route('leadeo.artisans.access.reset', [$artisan, $acc]) }}" onsubmit="return confirm('Créer un nouveau mot de passe provisoire ? L’ancien ne marchera plus.')">@csrf</form>
      @endforeach
      @if ($artisan->users->isNotEmpty())<hr style="border:0;border-top:1px solid var(--line);margin:14px 0">@endif
    @else
      <p class="small"><b>Comptes de l’artisan :</b> {{ $artisan->users->pluck('email')->implode(', ') ?: 'aucun pour l’instant' }}</p>
    @endif
    @if (auth()->user()->isAdmin())
      <form method="POST" action="{{ route('leadeo.artisans.access', $artisan) }}" class="form-grid" style="margin-bottom:16px">
        @csrf
        <label class="f">Nom<input class="input" name="name" value="{{ $artisan->director_name }}" required></label>
        <label class="f">E-mail de connexion<input class="input" type="email" name="email" value="{{ $artisan->director_email }}" required></label>
        <div class="full"><button class="btn btn-sm btn-dark" type="submit">{{ $artisan->users->isEmpty() ? 'Créer l’accès à son espace' : 'Ajouter un autre accès' }}</button></div>
      </form>
    @endif
    <p class="small"><b>Formulaire du site :</b> les demandes arrivent dans « Demandes à vérifier » si le formulaire envoie vers :</p>
    <code style="display:block;padding:10px 12px;border-radius:12px;background:var(--paper);border:1px solid var(--line);font-size:12px;word-break:break-all">{{ route('demande.store', $artisan->form_key) }}</code>
  </section>
</div>
@endsection
