@extends('layouts.app', ['title' => 'Ajouter un chantier'])
@section('content')
<div class="crumbs"><a href="{{ route('espace.accueil') }}">Accueil</a><span class="here">Ajouter un chantier</span></div>
<div class="page-head"><div><div class="eyebrow">Nouveau chantier</div><h1>Ajouter un <em>chantier</em></h1><p class="subtitle">Une fiche client est créée avec ces informations.</p></div></div>

<form method="POST" action="{{ route('espace.chantiers.store') }}" class="grid g-main">
  @csrf
  <div style="display:flex;flex-direction:column;gap:18px">
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:12px">D’où vient ce chantier ?</h2>
      <div class="choice" id="source">
        @foreach (['recommandation' => 'Recommandation d’un client LEADEO', 'travaux_sup' => 'Travaux supplémentaires chez un client LEADEO', 'partenaire' => 'Un partenaire', 'artisan' => 'Mon propre client'] as $k => $v)
          <label><input type="radio" name="source" value="{{ $k }}" @checked(old('source', 'recommandation') === $k)><span>{{ $v }}</span></label>
        @endforeach
      </div>
      <div class="form-grid" style="margin-top:14px">
        <label class="f full" data-for="recommandation travaux_sup">Client LEADEO concerné
          <select class="input" name="parent_lead_id"><option value="">Choisir…</option>@foreach ($leadeoClients as $c)<option value="{{ $c->id }}" @selected(old('parent_lead_id') == $c->id)>{{ $c->client_name }} · {{ $c->project_type }}</option>@endforeach</select>
        </label>
        <label class="f full" data-for="partenaire">Partenaire
          <select class="input" name="partner_id"><option value="">Choisir…</option>@foreach ($partners as $p)<option value="{{ $p->id }}" @selected(old('partner_id') == $p->id)>{{ $p->name }}</option>@endforeach</select>
        </label>
      </div>
    </section>
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:12px">Le client</h2>
      <div class="form-grid">
        <label class="f">Nom et prénom<input class="input" name="client_name" value="{{ old('client_name') }}" required></label>
        <label class="f">Téléphone<input class="input" name="client_phone" value="{{ old('client_phone') }}"></label>
        <label class="f">E-mail<input class="input" type="email" name="client_email" value="{{ old('client_email') }}"></label>
        <label class="f">Adresse du chantier<input class="input" name="address" value="{{ old('address') }}"></label>
        <label class="f">Code postal<input class="input" name="postal_code" value="{{ old('postal_code') }}"></label>
        <label class="f">Ville<input class="input" name="city" value="{{ old('city') }}"></label>
      </div>
    </section>
    <section class="card">
      <h2 style="font-size:22px;margin-bottom:12px">Le brief</h2>
      <div class="form-grid">
        <label class="f">Travaux<input class="input" name="project_type" value="{{ old('project_type') }}" required placeholder="Salle de bain, extension…"></label>
        <label class="f">Type de bien<input class="input" name="property_type" value="{{ old('property_type') }}" placeholder="Maison, appartement…"></label>
        <label class="f">Budget<input class="input" name="budget" value="{{ old('budget') }}"></label>
        <label class="f">Début souhaité<input class="input" name="desired_start" value="{{ old('desired_start') }}"></label>
        <label class="f">Montant estimé (€ HT)<input class="input" type="number" name="estimated_amount" value="{{ old('estimated_amount') }}"></label>
        <label class="f">Où en êtes-vous ?<select class="input" name="status">@foreach (['nouveau' => 'Pas encore contacté', 'contacte' => 'Contacté', 'visite' => 'Visite prévue ou faite', 'devis_a_faire' => 'Devis à faire'] as $k => $v)<option value="{{ $k }}" @selected(old('status') === $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="f full">Description<textarea class="input" name="description">{{ old('description') }}</textarea></label>
      </div>
    </section>
  </div>
  <aside><div class="card" style="position:sticky;top:90px">
    <p class="small muted" style="margin-top:0">LEADEO est prévenu automatiquement. Le dépôt du devis se fait ensuite depuis la fiche.</p>
    <button class="btn btn-primary" type="submit" style="width:100%;justify-content:center">Ajouter le chantier</button>
  </div></aside>
</form>
<script>
  (function () {
    const radios = document.querySelectorAll('#source input');
    const blocks = document.querySelectorAll('[data-for]');
    function sync() {
      const v = document.querySelector('#source input:checked')?.value;
      blocks.forEach(b => { b.hidden = !b.dataset.for.split(' ').includes(v); });
    }
    radios.forEach(r => r.addEventListener('change', sync)); sync();
  })();
</script>
@endsection
