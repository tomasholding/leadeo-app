@extends('layouts.app', ['title' => 'Demandes à vérifier'])
@section('content')
<div class="page-head">
  <div>
    <div class="eyebrow">Avant transmission à l’artisan</div>
    <h1>Demandes à <em>vérifier</em></h1>
    <p class="subtitle">Vous appelez, vous complétez, vous transmettez. L’artisan ne reçoit que des prospects vérifiés.</p>
  </div>
  <button class="btn btn-primary" type="button" onclick="document.getElementById('nouveau-client').showModal()">@include('partials.icon', ['name' => 'plus', 's' => 16]) Nouveau client</button>
</div>

<dialog id="nouveau-client" class="modal" aria-labelledby="nouveau-client-titre" @if (request()->boolean('nouveau') || $errors->any()) data-open @endif>
  <form method="POST" action="{{ route('leadeo.demandes.store') }}">
    @csrf
    <div class="modal-head">
      <div><div class="eyebrow">Saisie LEADEO</div><h2 id="nouveau-client-titre">Nouveau <em>client</em></h2></div>
      <button class="btn-close" type="button" aria-label="Fermer" onclick="this.closest('dialog').close()">×</button>
    </div>
    <div class="form-grid">
      <label class="f">Client<input class="input" name="client_name" value="{{ old('client_name') }}" required autofocus></label>
      <label class="f">Téléphone<input class="input" name="client_phone" value="{{ old('client_phone') }}"></label>
      <label class="f">E-mail<input class="input" type="email" name="client_email" value="{{ old('client_email') }}"></label>
      <label class="f">Ville<input class="input" name="city" value="{{ old('city') }}"></label>
      <label class="f">Travaux<input class="input" name="project_type" value="{{ old('project_type') }}"></label>
      <label class="f">Budget<input class="input" name="budget" value="{{ old('budget') }}"></label>
      <label class="f">Artisan<select class="input" name="artisan_id"><option value="">À choisir après votre appel</option>@foreach ($artisans as $a)<option value="{{ $a->id }}" @selected(old('artisan_id') == $a->id)>{{ $a->name }}</option>@endforeach</select></label>
      <label class="f">Provenance<select class="input" name="source"><option value="manuel">Saisie LEADEO</option><option value="partenaire" @selected(old('source') === 'partenaire')>Partenaire</option><option value="ads" @selected(old('source') === 'ads')>Google Ads (appel)</option><option value="site" @selected(old('source') === 'site')>Site</option></select></label>
      <label class="f full">Partenaire (si partenaire)<select class="input" name="partner_id"><option value="">—</option>@foreach ($partners as $p)<option value="{{ $p->id }}" @selected(old('partner_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></label>
      <label class="f full">Description<textarea class="input" name="description" rows="3">{{ old('description') }}</textarea></label>
    </div>
    <div class="modal-foot">
      <button class="btn" type="button" onclick="this.closest('dialog').close()">Annuler</button>
      <button class="btn btn-primary" type="submit">Ajouter à vérifier</button>
    </div>
  </form>
</dialog>
<script>
  (function () {
    var d = document.getElementById('nouveau-client');
    if (d.hasAttribute('data-open')) d.showModal();
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
  })();
</script>

<div class="sticky-band" style="background:var(--cream);padding:6px 0">
  <div class="filters">
    <a class="pill {{ $tab === 'a_verifier' ? 'on' : '' }}" href="{{ route('leadeo.demandes.index', ['artisan' => $artisanId]) }}">À vérifier <span class="c">{{ $counts['a_verifier'] }}</span></a>
    <a class="pill {{ $tab === 'transmises' ? 'on' : '' }}" href="{{ route('leadeo.demandes.index', ['vue' => 'transmises', 'artisan' => $artisanId]) }}">Transmises</a>
    <a class="pill {{ $tab === 'ecartees' ? 'on' : '' }}" href="{{ route('leadeo.demandes.index', ['vue' => 'ecartees', 'artisan' => $artisanId]) }}">Écartées</a>
    <form method="GET" style="margin-left:auto"><input type="hidden" name="vue" value="{{ $tab }}">
      <select class="input" name="artisan" onchange="this.form.submit()" aria-label="Filtrer par artisan" style="padding:8px 12px"><option value="">Tous les artisans</option>@foreach ($artisans as $a)<option value="{{ $a->id }}" @selected($artisanId === $a->id)>{{ $a->name }}</option>@endforeach</select>
    </form>
  </div>
</div>

<div class="split">
  <nav class="queue" aria-label="Liste des demandes">
    @forelse ($leads as $l)
      <a href="{{ route('leadeo.demandes.index', ['vue' => $tab, 'artisan' => $artisanId, 'id' => $l->id]) }}" class="{{ $current?->id === $l->id ? 'on' : '' }}">
        <div style="display:flex;justify-content:space-between;gap:8px"><b>{{ $l->client_name }}</b><span class="small muted nowrap">{{ $l->created_at->diffForHumans(null, true) }}</span></div>
        <div class="small muted">{{ $l->project_type ?: 'Projet à préciser' }}@if($l->city) · {{ $l->city }}@endif</div>
        <div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap">
          <span class="badge">{{ $l->artisan?->name ?? 'Sans artisan' }}</span>
          @if ($l->status === 'a_rappeler')<span class="badge warn">À rappeler</span>@elseif ($l->status === 'a_verifier')<span class="badge danger">Nouvelle</span>@endif
        </div>
      </a>
    @empty
      <div class="empty">Aucune demande ici.</div>
    @endforelse
  </nav>

  @if ($current)
  <div style="display:flex;flex-direction:column;gap:18px">
    <section class="card">
      <div class="card-head">
        <div>
          <div class="eyebrow">{{ $current->reference }} · {{ \App\Models\Lead::SOURCES[$current->source] ?? $current->source }}@if($current->partner) · {{ $current->partner->name }}@endif · reçue {{ $current->created_at->translatedFormat('j F à H\hi') }}</div>
          <h2>{{ $current->client_name }}</h2>
        </div>
        <div class="actions">
          @if ($current->client_phone)<a class="btn btn-sm" href="tel:{{ $current->client_phone }}">@include('partials.icon', ['name' => 'phone', 's' => 15]) {{ $current->client_phone }}</a>@endif
          @if ($current->client_email)<a class="btn btn-sm" href="mailto:{{ $current->client_email }}">@include('partials.icon', ['name' => 'mail', 's' => 15]) E-mail</a>@endif
        </div>
      </div>
      @if ($duplicates->count())
        <div class="errors" style="margin-bottom:12px">Ce client est déjà connu chez {{ $current->artisan?->name }} :
          @foreach ($duplicates as $d)<a href="{{ route('dossier.show', $d) }}">{{ $d->reference }} ({{ \App\Models\Lead::statusLabel($d->status) }})</a>@if(!$loop->last), @endif @endforeach
        </div>
      @elseif ($current->artisan)
        <p class="small" style="color:var(--ok);margin:0 0 12px">@include('partials.icon', ['name' => 'check', 's' => 14]) Aucun doublon chez {{ $current->artisan->name }}.</p>
      @endif

      <form method="POST" action="{{ route('leadeo.demandes.update', $current) }}">
        @csrf @method('PUT')
        <div class="form-grid">
          <label class="f">Client<input class="input" name="client_name" value="{{ $current->client_name }}" required></label>
          <label class="f">Téléphone<input class="input" name="client_phone" value="{{ $current->client_phone }}"></label>
          <label class="f">E-mail<input class="input" type="email" name="client_email" value="{{ $current->client_email }}"></label>
          <label class="f">Adresse<input class="input" name="address" value="{{ $current->address }}"></label>
          <label class="f">Code postal<input class="input" name="postal_code" value="{{ $current->postal_code }}"></label>
          <label class="f">Ville<input class="input" name="city" value="{{ $current->city }}"></label>
          <label class="f">Type de bien<input class="input" name="property_type" value="{{ $current->property_type }}"></label>
          <label class="f">Travaux<input class="input" name="project_type" value="{{ $current->project_type }}"></label>
          <label class="f">Budget<input class="input" name="budget" value="{{ $current->budget }}"></label>
          <label class="f">Début souhaité<input class="input" name="desired_start" value="{{ $current->desired_start }}"></label>
          <label class="f">Montant estimé (€)<input class="input" type="number" name="estimated_amount" value="{{ $current->estimated_amount }}"></label>
          <label class="f">Partenaire<select class="input" name="partner_id"><option value="">—</option>@foreach ($partners as $p)<option value="{{ $p->id }}" @selected($current->partner_id === $p->id)>{{ $p->name }}</option>@endforeach</select></label>
          <label class="f full">Description du client<textarea class="input" name="description">{{ $current->description }}</textarea></label>
        </div>
        <div class="actions" style="margin-top:12px"><button class="btn" type="submit">Enregistrer le brief</button></div>
      </form>

      @if ($current->brief)
        <details style="margin-top:14px"><summary class="small strong">Formulaire reçu tel quel ({{ count($current->brief) }} champs)</summary>
          <dl class="dl" style="margin-top:10px">@foreach ($current->brief as $k => $v)<dt>{{ str_replace('_', ' ', $k) }}</dt><dd>{{ $v }}</dd>@endforeach</dl>
        </details>
      @endif
    </section>

    @if (! $current->isTransmitted() && $current->status !== 'ecarte')
    <section class="card gold">
      <div class="card-head"><div><div class="eyebrow">Après votre appel</div><h2>Transmettre à <em>l’artisan</em></h2></div></div>
      @if ($artisans->isEmpty())
        <p class="muted">Aucun artisan pour l’instant. <a href="{{ route('leadeo.artisans.create') }}">Créez son espace</a>, puis revenez transmettre cette demande.</p>
      @else
      <form method="POST" action="{{ route('leadeo.demandes.transmit', $current) }}">
        @csrf
        <div class="form-grid">
          <label class="f">Artisan<select class="input" name="artisan_id" required>@foreach ($artisans as $a)<option value="{{ $a->id }}" @selected($current->artisan_id === $a->id)>{{ $a->name }}</option>@endforeach</select></label>
          <label class="f">Commission<select class="input" name="category" required>
            <option value="nouveau_client">Nouveau client · 18 %</option>
            <option value="premier_partenaire" @selected($current->source === 'partenaire')>1er chantier d’un partenaire · 18 %</option>
            <option value="suivant">Recommandation, travaux sup., chantier suivant · 10 %</option>
            <option value="hors_commission">Hors commission</option>
          </select></label>
          <label class="f full">Votre note pour l’artisan<textarea class="input" name="leadeo_note" placeholder="Ce que vous avez vérifié au téléphone : urgence, financement, disponibilités…">{{ old('leadeo_note', $current->leadeo_note) }}</textarea></label>
        </div>
        <p class="small muted">Le taux exact vient du contrat de l’artisan. La transmission est datée dans le dossier.</p>
        <div class="actions"><button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'arrow', 's' => 16]) Transmettre</button></div>
      </form>
      @endif
      <div class="actions" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line)">
        <form method="POST" action="{{ route('leadeo.demandes.callback', $current) }}">@csrf<button class="btn btn-sm" type="submit">@include('partials.icon', ['name' => 'clock', 's' => 14]) Pas de réponse · à rappeler</button></form>
        <form method="POST" action="{{ route('leadeo.demandes.discard', $current) }}" class="actions">@csrf
          <select class="input" name="reason" aria-label="Motif" style="width:auto;padding:6px 10px">@foreach (\App\Models\Lead::DISCARD_REASONS as $r)<option>{{ $r }}</option>@endforeach</select>
          <button class="btn btn-sm" type="submit">Écarter</button>
        </form>
      </div>
    </section>
    @endif

    <section class="card">
      <div class="card-head"><h2>Historique</h2></div>
      <ul class="timeline">@foreach ($current->events as $e)<li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->format('d/m H:i') }}</time><span>{{ $e->description }}@if($e->user) <span class="muted">· {{ $e->user->name }}</span>@endif</span></li>@endforeach</ul>
    </section>
  </div>
  @else
    <div class="card empty">Rien à vérifier pour le moment. Les demandes des sites arrivent ici automatiquement.</div>
  @endif
</div>
@endsection
