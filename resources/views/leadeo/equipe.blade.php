@extends('layouts.app', ['title' => 'Équipe et accès'])
@section('content')
<div class="page-head">
  <div><div class="eyebrow">Organisation</div><h1>Équipe et <em>accès</em></h1><p class="subtitle">Un commercial ne voit que les artisans cochés : ni les autres dans le menu, ni dans la recherche, ni dans les chiffres.</p></div>
</div>

<section class="card">
  <div class="card-head"><h2>Équipe LEADEO</h2></div>
  <table class="table">
    <tr><th>Membre</th><th>Rôle</th><th>Artisans visibles</th><th>Actif</th><th></th></tr>
    @foreach ($staff as $s)
      @php $f = 'm'.$s->id; $self = $s->is(auth()->user()); @endphp
      <tr>
        <td><b>{{ $s->name }}</b><div class="small muted">{{ $s->email }}</div></td>
        <td>@if($self)<input type="hidden" form="{{ $f }}" name="role" value="admin"><span class="badge dark">Administrateur</span>@else<select class="input" form="{{ $f }}" name="role" style="width:auto" aria-label="Rôle">@foreach (['admin' => 'Administrateur', 'commercial' => 'Commercial'] as $k => $v)<option value="{{ $k }}" @selected($s->role === $k)>{{ $v }}</option>@endforeach</select>@endif</td>
        <td>
          @if ($s->isAdmin())<span class="muted small">Tous les artisans</span>@else
          <div class="choice">@foreach ($artisans as $a)<label><input type="checkbox" form="{{ $f }}" name="artisans[]" value="{{ $a->id }}" @checked($s->assignedArtisans->contains($a))><span>{{ $a->name }}</span></label>@endforeach</div>@endif
        </td>
        <td>@if($self)<span class="badge ok">Oui</span>@else<input type="hidden" form="{{ $f }}" name="active" value="0"><label class="check"><input type="checkbox" form="{{ $f }}" name="active" value="1" @checked($s->active) aria-label="Actif"></label>@endif</td>
        <td class="num"><form id="{{ $f }}" method="POST" action="{{ route('leadeo.equipe.update', $s) }}">@csrf @method('PUT')<button class="btn btn-sm" type="submit">Enregistrer</button></form></td>
      </tr>
    @endforeach
  </table>
  <p class="small muted">Administrateur : voit tout, crée les espaces, règle la rémunération des partenaires. Commercial : uniquement ses artisans, sans la rémunération des partenaires.</p>
</section>

<div class="grid g2">
  <section class="card gold">
    <div class="card-head"><h2>Inviter un <em>commercial</em></h2></div>
    <form method="POST" action="{{ route('leadeo.equipe.store') }}">
      @csrf
      <div class="form-grid">
        <label class="f">Nom<input class="input" name="name" required></label>
        <label class="f">E-mail<input class="input" type="email" name="email" required></label>
        <label class="f">Rôle<select class="input" name="role"><option value="commercial">Commercial</option><option value="admin">Administrateur</option></select></label>
        <div class="f full">Artisans confiés<div class="choice">@foreach ($artisans as $a)<label><input type="checkbox" name="artisans[]" value="{{ $a->id }}"><span>{{ $a->name }}</span></label>@endforeach</div></div>
      </div>
      <div class="actions" style="margin-top:14px"><button class="btn btn-primary" type="submit">Créer le compte</button></div>
    </form>
  </section>
  <section class="card">
    <div class="card-head"><h2>Comptes artisans</h2></div>
    <table class="table">
      @forelse ($artisanUsers as $au)
        <tr><td><b>{{ $au->name }}</b><div class="small muted">{{ $au->email }}</div></td><td>{{ $au->artisan?->name }}</td></tr>
      @empty
        <tr><td class="empty">Créez l’accès d’un artisan depuis sa fiche.</td></tr>
      @endforelse
    </table>
  </section>
</div>
@endsection
