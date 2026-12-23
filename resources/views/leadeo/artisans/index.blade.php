@extends('layouts.app', ['title' => 'Artisans'])
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Réseau</div><h1>Mes <em>artisans</em></h1><p class="subtitle">Chaque artisan a son espace, son contrat et son équipe LEADEO.</p></div>
</div>
<div class="grid g3">
  @forelse ($artisans as $a)
    <section class="card">
      <div class="card-head">
        <div style="display:flex;gap:12px;align-items:center">
          <span class="tag-art"><i style="width:42px;height:42px;border-radius:12px;font-size:14px">{{ $a->initials() }}</i></span>
          <div><h2 style="font-size:21px">{{ $a->name }}</h2><div class="small muted">{{ $a->trades }}@if($a->city) · {{ $a->city }}@endif</div></div>
        </div>
        <span class="badge {{ $a->status === 'actif' ? 'ok' : 'gold' }}">{{ \App\Models\Artisan::STATUSES[$a->status] }}</span>
      </div>
      <dl class="dl">
        <dt>Prospects en cours</dt><dd>{{ $stats[$a->id]['open'] }}</dd>
        <dt>Signé {{ now()->year }}</dt><dd>{{ keuros($stats[$a->id]['signed']) }}</dd>
        <dt>À régler</dt><dd>{{ $stats[$a->id]['due'] ? euros($stats[$a->id]['due']) : '—' }}</dd>
        <dt>Lancement</dt><dd>{{ $a->launchDone() }}/{{ count(\App\Models\Artisan::LAUNCH_STEPS) }}@if($a->nextLaunchStep()) <span class="muted">· {{ $a->nextLaunchStep() }}</span>@endif</dd>
        <dt>Équipe</dt><dd>{{ $a->team->pluck('name')->implode(', ') ?: '—' }}</dd>
      </dl>
      <div class="actions" style="margin-top:14px"><a class="btn btn-dark btn-sm" href="{{ route('leadeo.artisans.show', $a) }}">Piloter</a></div>
    </section>
  @empty
    <div class="card empty">Aucun artisan. @if(auth()->user()->isAdmin())<a href="{{ route('leadeo.artisans.create') }}">Créer le premier espace artisan</a>@endif</div>
  @endforelse
</div>
@endsection
