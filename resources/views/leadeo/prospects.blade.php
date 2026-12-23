@extends('layouts.app', ['title' => 'Prospects'])
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Tous les artisans</div><h1>Les <em>prospects</em></h1><p class="subtitle">Ce que chaque artisan voit dans son espace, réuni ici.</p></div>
</div>
<div class="sticky-band" style="background:var(--cream);padding:6px 0">
  <form class="filters" method="GET">
    <a class="pill {{ !$artisanId && !$showLost ? 'on' : '' }}" href="{{ route('leadeo.prospects') }}">Tous</a>
    @foreach ($artisans as $a)
      <a class="pill {{ $artisanId === $a->id ? 'on' : '' }}" href="{{ route('leadeo.prospects', ['artisan' => $a->id]) }}">{{ $a->name }}</a>
    @endforeach
    <a class="pill {{ $showLost ? 'on' : '' }}" href="{{ route('leadeo.prospects', ['perdus' => 1, 'artisan' => $artisanId]) }}">Perdus</a>
    @if (request('q'))<span class="badge dark">Recherche : {{ request('q') }}</span><a class="btn-link small" href="{{ route('leadeo.prospects') }}">Effacer</a>@endif
  </form>
</div>
@include('partials.board', ['showArtisan' => true])
@endsection
