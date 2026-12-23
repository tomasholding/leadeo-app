@extends('layouts.app', ['title' => 'Partenaires'])
@php $admin = auth()->user()->isAdmin(); @endphp
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Réseau</div><h1>Mes <em>partenaires</em></h1><p class="subtitle">Les apporteurs d’affaires que vous avez trouvés, et les artisans auxquels ils envoient des projets.</p></div>
</div>

<section class="card">
  <table class="table">
    <tr><th>Partenaire</th><th>Profil</th>@if($admin)<th>Rémunération 🔒</th>@endif<th>Artisans</th><th class="num">Envoyés</th><th class="num">Signés</th><th class="num">Signé HT</th></tr>
    @forelse ($partners as $p)
      <tr>
        <td><b>{{ $p->name }}</b><div class="small muted">{{ $p->contact_name }}@if($p->type) · {{ $p->type }}@endif</div></td>
        <td><span class="badge {{ $p->profile === 'pilote' ? 'gold' : '' }}">{{ $p->profile === 'pilote' ? 'Pilote le projet' : 'Transmet' }}</span></td>
        @if($admin)<td>{!! $p->is_paid ? '<span class="badge gold">'.e(pct($p->pay_rate)).' du HT</span>' : '<span class="muted">Non</span>' !!}</td>@endif
        <td class="small">{{ $p->artisans->pluck('name')->implode(', ') ?: '—' }}</td>
        <td class="num">{{ $stats[$p->id]['sent'] }}</td><td class="num">{{ $stats[$p->id]['signed'] }}</td><td class="num">{{ keuros($stats[$p->id]['amount']) }}</td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">Aucun partenaire pour l’instant.</td></tr>
    @endforelse
  </table>
  @if($admin)<p class="small muted">🔒 Rémunération : visible par vous seul, ni par les commerciaux ni par les artisans.</p>@endif
</section>

<section class="card gold">
  <div class="card-head"><div><div class="eyebrow">C’est vous qui les créez</div><h2>Nouveau <em>partenaire</em></h2></div></div>
  <form method="POST" action="{{ route('leadeo.partenaires.store') }}">
    @csrf
    <div class="form-grid">
      <label class="f">Structure<input class="input" name="name" required></label>
      <label class="f">Contact<input class="input" name="contact_name"></label>
      <label class="f">E-mail<input class="input" type="email" name="email"></label>
      <label class="f">Téléphone<input class="input" name="phone"></label>
      <label class="f">Type<input class="input" name="type" placeholder="Architecte, agence, syndic…"></label>
      <div class="f">Façon de travailler<div class="choice"><label><input type="radio" name="profile" value="transmet" checked><span>Transmet des contacts</span></label><label><input type="radio" name="profile" value="pilote"><span>Pilote les projets</span></label></div></div>
      <div class="f full">Artisans auxquels il envoie des projets<div class="choice">@foreach ($artisans as $a)<label><input type="checkbox" name="artisans[]" value="{{ $a->id }}"><span>{{ $a->name }}</span></label>@endforeach</div></div>
      @if($admin)
        <div class="f">Rémunération<div class="choice"><label><input type="radio" name="is_paid" value="0" checked><span>Non rémunéré</span></label><label><input type="radio" name="is_paid" value="1"><span>Rémunéré</span></label></div></div>
        <label class="f">Pourcentage du montant HT du devis signé<input class="input" type="number" step="0.1" name="pay_rate" placeholder="5"></label>
      @endif
    </div>
    <div class="actions" style="margin-top:14px"><button class="btn btn-primary" type="submit">Ajouter le partenaire</button></div>
  </form>
  <p class="small muted">L’espace partenaire (envoi de projets, suivi) arrive dans une prochaine étape.</p>
</section>
@endsection
