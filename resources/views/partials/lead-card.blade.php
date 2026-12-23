@php
  $d = $lead->daysInStatus();
  $late = match ($lead->status) {
    'nouveau' => $d >= 1, 'contacte', 'visite' => $d >= 3, 'devis_a_faire' => $d >= 2, 'devis_envoye' => $d >= 7, default => false,
  };
@endphp
<a class="lead-card" href="{{ route('dossier.show', $lead) }}">
  <div class="t">{{ $lead->client_name }}</div>
  <div class="s">{{ $lead->project_type ?: 'Projet à préciser' }}@if($lead->city) · {{ $lead->city }}@endif</div>
  <div class="row">
    @if (!empty($showArtisan) && $lead->artisan)
      <span class="tag-art"><i>{{ $lead->artisan->initials() }}</i>{{ \Illuminate\Support\Str::limit($lead->artisan->name, 16) }}</span>
    @else
      <span class="badge">{{ $lead->sourceLabel() }}</span>
    @endif
    <span class="strong small nowrap">{{ $lead->displayAmount() ? euros($lead->displayAmount()) : '' }}@if($lead->quote_amount_ht === null && $lead->estimated_amount) <span class="muted">estimé</span>@endif</span>
  </div>
  <div class="row">
    @if ($lead->status === 'signe' && $lead->commission)
      <span class="badge gold">{{ pct($lead->commission->rate) }} · {{ euros($lead->commission->amount) }}</span>
      <span class="badge {{ $lead->commission->status === 'previsionnel' ? '' : 'ok' }}">{{ $lead->commission->status === 'previsionnel' ? 'Acompte attendu' : 'Acompte reçu' }}</span>
    @elseif ($late)
      <span class="badge danger">{{ $lead->status === 'nouveau' ? 'À contacter' : 'En attente depuis '.$d.' j' }}</span>
    @else
      <span class="badge">{{ $d === 0 ? 'Aujourd’hui' : 'Depuis '.$d.' j' }}</span>
    @endif
  </div>
</a>
