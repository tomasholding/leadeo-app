@php
  $u = auth()->user();
  $isArtisan = $u->isArtisan();
  $toVerify = $u->isStaff() ? \App\Models\Lead::visibleTo($u)->toVerify()->count() : 0;
  $newLeads = $isArtisan ? \App\Models\Lead::visibleTo($u)->where('status', 'nouveau')->count() : 0;
  $nav = $isArtisan ? [
    'Mon activité' => [
      ['Accueil', 'espace.accueil', 'home', null],
      ['Prospects', 'espace.prospects', 'target', $newLeads],
    ],
  ] : [
    'Pilotage' => [
      ['Tableau de bord', 'leadeo.dashboard', 'home', null],
      ['Demandes à vérifier', 'leadeo.demandes.index', 'inbox', $toVerify],
      ['Prospects', 'leadeo.prospects', 'target', null],
      ['Commissions', 'leadeo.commissions.index', 'euro', null],
      ['To-do list', 'leadeo.todo.index', 'todo', $u->isStaff() ? \App\Models\Todo::where('user_id', $u->id)->whereNull('done_at')->count() : null],
    ],
    'Réseau' => [
      ['Artisans', 'leadeo.artisans.index', 'briefcase', null],
      ['Partenaires', 'leadeo.partenaires.index', 'handshake', null],
    ],
    'Organisation' => array_filter([
      $u->isAdmin() ? ['Équipe et accès', 'leadeo.equipe.index', 'shield', null] : null,
      ['Mon compte', 'compte', 'settings', null],
    ]),
  ];
  if ($isArtisan) { $nav['Mon espace'] = [['Mon compte', 'compte', 'settings', null]]; }
  $current = request()->route()?->getName() ?? '';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title ?? 'LEADEO' }} · {{ $isArtisan ? ($u->artisan?->name ?? 'Espace artisan') : 'LEADEO' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500..700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/leadeo.css') }}?v={{ filemtime(public_path('css/leadeo.css')) }}">
</head>
<body>
<div class="app">
  <aside class="side" aria-label="Menu principal">
    <a class="brand" href="{{ url('/') }}">
      <span class="brand-mark">@include('partials.logo', ['size' => 54])</span>
      <span class="brand-name">LEADEO</span>
      <span class="brand-sub">{{ $isArtisan ? 'Espace artisan' : 'Espace commercial' }}</span>
    </a>
    <nav class="nav" aria-label="Rubriques">
      @foreach ($nav as $group => $items)
        <div class="nav-group">
          <div class="nav-title">— {{ $group }}</div>
          @foreach ($items as [$label, $route, $icon, $count])
            @php $active = $current === $route || (str_ends_with($route, '.index') && str_starts_with($current, substr($route, 0, -5))); @endphp
            <a href="{{ route($route) }}" class="{{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
              @include('partials.icon', ['name' => $icon]) <span>{{ $label }}</span>
              @if ($count) <span class="count">{{ $count }}</span> @endif
            </a>
          @endforeach
        </div>
      @endforeach
    </nav>
    <div class="side-foot">
      <a class="me" href="{{ route('compte') }}">
        <span class="avatar">{{ $u->initials() }}</span>
        <span>{{ $u->name }}<small>{{ \App\Models\User::ROLES[$u->role] }}</small></span>
      </a>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-logout" type="submit">Déconnexion</button></form>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <form class="search" method="GET" action="{{ $isArtisan ? route('espace.prospects') : route('leadeo.prospects') }}" role="search">
        @include('partials.icon', ['name' => 'search', 's' => 16])
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un client, une ville…" aria-label="Rechercher">
      </form>
      <span class="spacer"></span>
      @if ($isArtisan)
        <a class="btn btn-primary" href="{{ route('espace.chantiers.create') }}">@include('partials.icon', ['name' => 'plus', 's' => 16]) Ajouter un chantier</a>
      @else
        @if ($u->isAdmin())
          <a class="btn" href="{{ route('leadeo.artisans.create') }}">Nouvel espace artisan</a>
        @endif
        <a class="btn btn-primary" href="{{ route('leadeo.demandes.index', ['nouveau' => 1]) }}">@include('partials.icon', ['name' => 'plus', 's' => 16]) Nouveau client</a>
      @endif
    </header>

    <main class="content" id="contenu">
      @if (session('ok')) <div class="flash" role="status">{{ session('ok') }}</div> @endif
      @if ($errors->any())
        <div class="errors" role="alert"><strong>À corriger :</strong><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
</body>
</html>
