@extends('layouts.app', ['title' => 'To-do list'])
@section('content')
@php $q = $current ? ['liste' => $current->id] : []; @endphp
<div class="page-head">
  <div>
    <div class="eyebrow">Organisation</div>
    <h1>Ma <em>to-do list</em></h1>
    <p class="subtitle">Vos notes et vos tâches, écrites comme vous voulez. Personne d’autre ne les voit.</p>
  </div>
</div>

<div class="todo-wrap">
  <nav class="todo-lists" aria-label="Mes listes">
    <div class="eyebrow" style="padding:4px 12px 8px">Mes listes</div>
    <a href="{{ route('leadeo.todo.index') }}" class="{{ $current ? '' : 'on' }}" @unless($current) aria-current="page" @endunless><span>Tout</span><span>{{ $allOpen }}</span></a>
    @foreach ($lists as $l)
      <a href="{{ route('leadeo.todo.index', ['liste' => $l->id]) }}" class="{{ $current?->id === $l->id ? 'on' : '' }}" @if($current?->id === $l->id) aria-current="page" @endif><span>{{ $l->name }}</span><span>{{ $l->open_count }}</span></a>
    @endforeach
    <details class="todo-newlist">
      <summary>@include('partials.icon', ['name' => 'plus', 's' => 16]) Nouvelle liste</summary>
      <form method="POST" action="{{ route('leadeo.todo.lists.store') }}">
        @csrf
        <input class="input" name="name" placeholder="Nom de la liste" maxlength="80" required>
        <button class="btn btn-sm btn-primary" type="submit">Créer</button>
      </form>
    </details>
  </nav>

  <section class="todo-sheet" aria-labelledby="todo-title">
    <div class="todo-head">
      @if ($current)
        <form method="POST" action="{{ route('leadeo.todo.lists.update', $current) }}" class="todo-title-form">
          @csrf @method('PUT')
          <input id="todo-title" class="todo-title" name="name" value="{{ $current->name }}" maxlength="80" aria-label="Nom de la liste" required onchange="this.form.submit()">
        </form>
        <form method="POST" action="{{ route('leadeo.todo.lists.destroy', $current) }}" onsubmit="return confirm('Supprimer la liste « {{ addslashes($current->name) }} » et toutes ses tâches ?')">
          @csrf @method('DELETE')
          <button class="todo-icon" type="submit" title="Supprimer la liste" aria-label="Supprimer la liste">@include('partials.icon', ['name' => 'trash', 's' => 16])</button>
        </form>
      @else
        <h2 id="todo-title" class="todo-title">Tout</h2>
      @endif
      <span class="small muted" style="margin-left:auto;white-space:nowrap">{{ $open->count() }} à faire</span>
    </div>

    <ul class="todo-items">
      @foreach ($open as $t)
        <li class="todo-item">
          <form method="POST" action="{{ route('leadeo.todo.toggle', $t) }}">@csrf @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <button class="todo-check" type="submit" aria-label="Cocher « {{ $t->text }} »"></button>
          </form>
          <form method="POST" action="{{ route('leadeo.todo.update', $t) }}" class="todo-line">
            @csrf @method('PUT') @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <input type="hidden" name="todo_list_id" value="{{ $t->todo_list_id }}">
            <input class="todo-text" name="text" value="{{ $t->text }}" maxlength="500" required aria-label="Tâche" onchange="this.form.submit()">
            @if (! $current && $t->list)<span class="todo-tag">{{ $t->list->name }}</span>@endif
            <input class="todo-date {{ $t->due_date ? 'set' : '' }} {{ $t->due_date && $t->due_date->isPast() && ! $t->due_date->isToday() ? 'late' : '' }}" type="date" name="due_date" value="{{ $t->due_date?->format('Y-m-d') }}" aria-label="Échéance (facultative)" title="Échéance (facultative)" onchange="this.form.submit()">
          </form>
          <form method="POST" action="{{ route('leadeo.todo.destroy', $t) }}">@csrf @method('DELETE') @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <button class="todo-icon todo-del" type="submit" aria-label="Supprimer « {{ $t->text }} »" title="Supprimer">@include('partials.icon', ['name' => 'trash', 's' => 15])</button>
          </form>
        </li>
      @endforeach
      <li class="todo-item todo-new">
        <span class="todo-check dashed" aria-hidden="true"></span>
        <form method="POST" action="{{ route('leadeo.todo.store') }}" class="todo-line">
          @csrf @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
          <input type="hidden" name="todo_list_id" value="{{ $current?->id }}">
          <input class="todo-text" name="text" placeholder="Écrire une tâche…" maxlength="500" required aria-label="Nouvelle tâche" @if (session('todo_focus', true)) autofocus @endif>
          <input class="todo-date" type="date" name="due_date" aria-label="Échéance (facultative)" title="Échéance (facultative)">
        </form>
      </li>
    </ul>

    @if ($done->isNotEmpty())
      <details class="todo-done" open>
        <summary>Terminées · {{ $done->count() }}</summary>
        <ul class="todo-items">
          @foreach ($done as $t)
            <li class="todo-item is-done">
              <form method="POST" action="{{ route('leadeo.todo.toggle', $t) }}">@csrf @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <button class="todo-check checked" type="submit" aria-label="Décocher « {{ $t->text }} »">@include('partials.icon', ['name' => 'check', 's' => 13])</button>
              </form>
              <span class="todo-text">{{ $t->text }}</span>
              <form method="POST" action="{{ route('leadeo.todo.destroy', $t) }}">@csrf @method('DELETE') @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <button class="todo-icon todo-del" type="submit" aria-label="Supprimer « {{ $t->text }} »" title="Supprimer">@include('partials.icon', ['name' => 'trash', 's' => 15])</button>
              </form>
            </li>
          @endforeach
        </ul>
        <form method="POST" action="{{ route('leadeo.todo.clear') }}" style="margin-top:8px">@csrf @foreach ($q as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
          <button class="btn btn-sm" type="submit">Effacer les tâches terminées</button>
        </form>
      </details>
    @endif
    <p class="small muted" style="margin-top:18px">Entrée pour ajouter · cliquez sur une tâche pour la modifier · le rond pour cocher · la date est facultative.</p>
  </section>
</div>
@endsection
