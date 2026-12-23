@extends('layouts.app', ['title' => $artisan->exists ? 'Modifier '.$artisan->name : 'Nouvel espace artisan'])
@section('content')
<div class="crumbs"><a href="{{ route('leadeo.artisans.index') }}">Artisans</a><span class="here">{{ $artisan->exists ? $artisan->name : 'Nouvel espace' }}</span></div>
<div class="page-head"><div><div class="eyebrow">C’est vous qui les créez</div><h1>{{ $artisan->exists ? 'Modifier' : 'Nouvel espace' }} <em>artisan</em></h1></div></div>

<form method="POST" enctype="multipart/form-data" action="{{ $artisan->exists ? route('leadeo.artisans.update', $artisan) : route('leadeo.artisans.store') }}" class="grid g-main">
  @csrf @if($artisan->exists) @method('PUT') @endif
  <div style="display:flex;flex-direction:column;gap:18px">
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:14px">L’entreprise</h2>
      <div class="form-grid">
        <label class="f">Nom de l’entreprise<input class="input" name="name" value="{{ old('name', $artisan->name) }}" required></label>
        <label class="f">Métiers<input class="input" name="trades" value="{{ old('trades', $artisan->trades) }}" placeholder="Rénovation, isolation…"></label>
        <label class="f">Ville<input class="input" name="city" value="{{ old('city', $artisan->city) }}"></label>
        <label class="f">Zone d’intervention<input class="input" name="zone" value="{{ old('zone', $artisan->zone) }}" placeholder="Bordeaux Métropole, 25 km"></label>
        <label class="f">SIRET<input class="input" name="siret" value="{{ old('siret', $artisan->siret) }}"></label>
        <label class="f">Adresse<input class="input" name="address" value="{{ old('address', $artisan->address) }}"></label>
        <label class="f">Logo<input class="input" type="file" name="logo" accept="image/*"></label>
        <label class="f">Statut<select class="input" name="status">@foreach (\App\Models\Artisan::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $artisan->status) === $k)>{{ $v }}</option>@endforeach</select></label>
      </div>
    </section>
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:14px">Le dirigeant</h2>
      <div class="form-grid">
        <label class="f">Nom<input class="input" name="director_name" value="{{ old('director_name', $artisan->director_name) }}"></label>
        <label class="f">E-mail<input class="input" type="email" name="director_email" value="{{ old('director_email', $artisan->director_email) }}"></label>
        <label class="f">Téléphone<input class="input" name="director_phone" value="{{ old('director_phone', $artisan->director_phone) }}"></label>
      </div>
    </section>
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:14px">Le contrat</h2>
      <div class="form-grid">
        <label class="f">Nouveau client et 1er chantier partenaire (%)<input class="input" type="number" step="0.01" name="rate_new" value="{{ old('rate_new', $artisan->rate_new) }}" required></label>
        <label class="f">Recommandations, travaux sup., chantiers suivants (%)<input class="input" type="number" step="0.01" name="rate_followup" value="{{ old('rate_followup', $artisan->rate_followup) }}" required></label>
        <label class="f">Contrat signé le<input class="input" type="date" name="contract_signed_at" value="{{ old('contract_signed_at', $artisan->contract_signed_at?->format('Y-m-d')) }}"></label>
        <label class="f">Contrat (PDF)<input class="input" type="file" name="contract" accept="application/pdf">@if($artisan->contract_path)<a class="small" href="{{ route('leadeo.artisans.document', [$artisan, 'contrat']) }}">Voir le contrat actuel</a>@endif</label>
        <div class="full section-title">Assurance décennale de l’artisan</div>
        <div class="full choice">@foreach (\App\Models\Artisan::DECENNALE as $k => $v)<label><input type="radio" name="decennale_status" value="{{ $k }}" @checked(old('decennale_status', $artisan->decennale_status) === $k)><span>{{ $v }}</span></label>@endforeach</div>
        <label class="f">Assureur<input class="input" name="decennale_insurer" value="{{ old('decennale_insurer', $artisan->decennale_insurer) }}"></label>
        <label class="f">Valable jusqu’au<input class="input" type="date" name="decennale_until" value="{{ old('decennale_until', $artisan->decennale_until?->format('Y-m-d')) }}"></label>
        <label class="f full">Attestation (PDF, facultatif)<input class="input" type="file" name="decennale" accept="application/pdf">@if($artisan->decennale_path)<a class="small" href="{{ route('leadeo.artisans.document', [$artisan, 'decennale']) }}">Voir l’attestation actuelle</a>@endif</label>
      </div>
    </section>
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:14px">Acquisition</h2>
      <div class="form-grid">
        <label class="f">Budget Google Ads (€/mois)<input class="input" type="number" name="ads_budget" value="{{ old('ads_budget', $artisan->ads_budget) }}"></label>
        <label class="f">Shooting photo et vidéo le<input class="input" type="date" name="shooting_at" value="{{ old('shooting_at', $artisan->shooting_at?->format('Y-m-d')) }}"></label>
      </div>
    </section>
  </div>
  <aside style="display:flex;flex-direction:column;gap:18px">
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:6px">Équipe LEADEO</h2>
      <p class="small muted">Chaque personne cochée voit tout de cet artisan, et rien des autres.</p>
      @foreach ($staff as $s)
        <label class="check" style="margin-top:8px"><input type="checkbox" name="team[]" value="{{ $s->id }}" @checked(in_array($s->id, old('team', $artisan->exists ? $artisan->team->pluck('id')->all() : [auth()->id()])))> {{ $s->name }} <span class="muted small">· {{ \App\Models\User::ROLES[$s->role] }}</span></label>
      @endforeach
    </section>
    <button class="btn btn-primary" type="submit" style="justify-content:center">{{ $artisan->exists ? 'Enregistrer' : 'Créer l’espace artisan' }}</button>
  </aside>
</form>
@endsection
