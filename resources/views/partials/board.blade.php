<div class="board">
  @foreach ($columns as $key => $label)
    @php $items = $leads->get($key, collect()); @endphp
    <section class="col" aria-label="{{ $label }}">
      <div class="col-head"><b>{{ $label }} · {{ $items->count() }}</b><span>{{ keuros($items->sum(fn ($l) => $l->displayAmount() ?? 0)) }}</span></div>
      @forelse ($items as $lead)
        @include('partials.lead-card', ['lead' => $lead, 'showArtisan' => $showArtisan ?? false])
      @empty
        <div class="empty small">Aucun prospect</div>
      @endforelse
    </section>
  @endforeach
</div>
