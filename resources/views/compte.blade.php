@extends('layouts.app', ['title' => 'Mon compte'])
@section('content')
<div class="page-head"><div><div class="eyebrow">Mon espace</div><h1>Mon <em>compte</em></h1></div></div>
<form method="POST" action="{{ route('compte.update') }}" class="grid g2">
  @csrf @method('PUT')
  <section class="card">
    <h2 style="font-size:22px;margin-bottom:14px">Profil</h2>
    <div class="form-grid">
      <label class="f">Nom et prénom<input class="input" name="name" value="{{ old('name', $user->name) }}" required></label>
      <label class="f">Téléphone<input class="input" name="phone" value="{{ old('phone', $user->phone) }}"></label>
      <label class="f full">E-mail de connexion<input class="input" value="{{ $user->email }}" disabled></label>
    </div>
  </section>
  <section class="card">
    <h2 style="font-size:22px;margin-bottom:14px">Mot de passe</h2>
    <div class="form-grid">
      <label class="f full">Mot de passe actuel<input class="input" type="password" name="current_password" autocomplete="current-password"></label>
      <label class="f">Nouveau (10 caractères min.)<input class="input" type="password" name="password" autocomplete="new-password"></label>
      <label class="f">Confirmer<input class="input" type="password" name="password_confirmation" autocomplete="new-password"></label>
    </div>
  </section>
  <div><button class="btn btn-primary" type="submit">Enregistrer</button></div>
</form>
@endsection
