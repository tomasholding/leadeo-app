<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Connexion · LEADEO</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500..700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/leadeo.css') }}?v={{ filemtime(public_path('css/leadeo.css')) }}">
</head>
<body>
<div class="login">
  <div class="login-side">
    <span class="brand-mark" style="width:96px;height:96px">@include('partials.logo', ['size' => 74])</span>
    <span class="brand-name">LEADEO</span>
  </div>
  <div class="login-form">
    <form method="POST" action="{{ url('/connexion') }}">
      @csrf
      <div>
        <div class="eyebrow">Espace sécurisé</div>
        <h1 style="font-size:34px;margin-top:6px">Bon<em>jour</em></h1>
        <p class="subtitle">Connectez-vous à votre espace.</p>
      </div>
      @if ($errors->any()) <div class="errors" role="alert">{{ $errors->first() }}</div> @endif
      <label class="f">E-mail<input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
      <label class="f">Mot de passe<input class="input" type="password" name="password" required autocomplete="current-password"></label>
      <label class="check"><input type="checkbox" name="remember" value="1"> Rester connecté</label>
      <button class="btn btn-primary" type="submit" style="justify-content:center">Se connecter</button>
    </form>
  </div>
</div>
</body>
</html>
