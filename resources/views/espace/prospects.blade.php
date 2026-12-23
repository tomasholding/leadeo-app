@extends('layouts.app', ['title' => 'Prospects'])
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Mon activité</div><h1>Mes <em>prospects</em></h1></div>
</div>
<div class="sticky-band" style="background:var(--cream);padding:6px 0">
  <div class="filters">
    <a class="pill {{ !$source && !$showLost ? 'on' : '' }}" href="{{ route('espace.prospects') }}">Tous</a>
    @foreach (['leadeo' => 'Via LEADEO', 'partenaire' => 'Via partenaire', 'recommandation' => 'Recommandation'] as $k => $v)
      <a class="pill {{ $source === $k ? 'on' : '' }}" href="{{ route('espace.prospects', ['source' => $k]) }}">{{ $v }}</a>
    @endforeach
    <a class="pill {{ $showLost ? 'on' : '' }}" href="{{ route('espace.prospects', ['perdus' => 1]) }}">Perdus</a>
    @if (request('q'))<span class="badge dark">Recherche : {{ request('q') }}</span><a class="btn-link small" href="{{ route('espace.prospects') }}">Effacer</a>@endif
  </div>
</div>
@include('partials.board', ['showArtisan' => false])
@endsection
