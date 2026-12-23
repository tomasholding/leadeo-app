@extends('layouts.app', ['title' => $lead->client_name])
@php
  $staff = auth()->user()->isStaff();
  $order = array_keys(\App\Models\Lead::PIPELINE);
  $pos = array_search($lead->status, $order, true);
  $schedule = old('payments', $lead->payments->map(fn ($p) => ['label' => $p->label, 'percent' => (float) $p->percent, 'timing' => $p->timing])->all() ?: [
    ['label' => 'Acompte', 'percent' => 30, 'timing' => 'signature'],
    ['label' => 'Situation', 'percent' => 40, 'timing' => 'mi_chantier'],
    ['label' => 'Solde', 'percent' => 30, 'timing' => 'reception'],
  ]);
  $locked = $lead->payments->whereNotNull('declared_at')->isNotEmpty();
@endphp
@section('content')
<div class="crumbs">
  <a href="{{ $staff ? route('leadeo.prospects') : route('espace.prospects') }}">Prospects</a>
  <span class="here">{{ $lead->client_name }}</span>
</div>

<div class="sticky-band" style="background:var(--cream);padding:6px 0">
  <div class="page-head">
    <div>
      <div class="eyebrow">{{ $lead->reference }}@if($staff && $lead->artisan) · {{ $lead->artisan->name }}@endif · {{ $lead->sourceLabel() }}</div>
      <h1 style="font-size:32px">{{ $lead->client_name }} <span class="badge {{ $lead->status === 'signe' ? 'ok' : ($lead->status === 'perdu' ? 'danger' : 'dark') }}" style="vertical-align:middle;font-family:var(--sans)">{{ \App\Models\Lead::statusLabel($lead->status) }}</span></h1>
      <p class="subtitle">{{ $lead->project_type ?: 'Projet à préciser' }}@if($lead->city) · {{ $lead->city }}@endif</p>
    </div>
    <div class="actions">
      @if ($lead->client_phone)<a class="btn" href="tel:{{ $lead->client_phone }}">@include('partials.icon', ['name' => 'phone', 's' => 16]) Appeler</a>@endif
      @if ($lead->client_email)<a class="btn" href="mailto:{{ $lead->client_email }}">@include('partials.icon', ['name' => 'mail', 's' => 16]) E-mail</a>@endif
      @if ($lead->isTransmitted())
      <form method="POST" action="{{ route('dossier.status', $lead) }}" class="actions">
        @csrf
        <select class="input" name="status" aria-label="Nouveau statut" style="width:auto">
          @foreach (\App\Models\Lead::PIPELINE as $k => $v)<option value="{{ $k }}" @selected($lead->status === $k)>{{ $v }}</option>@endforeach
          <option value="perdu" @selected($lead->status === 'perdu')>Perdu</option>
        </select>
        <select class="input" name="reason" aria-label="Motif si perdu" style="width:auto"><option value="">Motif si perdu…</option>@foreach (\App\Models\Lead::LOST_REASONS as $r)<option>{{ $r }}</option>@endforeach</select>
        <button class="btn btn-primary" type="submit">Changer le statut</button>
      </form>
      @endif
    </div>
  </div>
</div>

@if ($duplicates->count())
  <div class="errors">Client déjà connu chez cet artisan : @foreach ($duplicates as $d)<a href="{{ route('dossier.show', $d) }}">{{ $d->reference }}</a>@if(!$loop->last), @endif @endforeach</div>
@endif

@if ($lead->isTransmitted())
<div class="steps">
  @foreach (\App\Models\Lead::PIPELINE as $k => $label)
    @php $i = array_search($k, $order, true); @endphp
    <div class="step {{ $lead->status === 'perdu' ? '' : ($pos !== false && $i < $pos ? 'done' : ($i === $pos ? 'now' : '')) }}">{{ $label }}</div>
  @endforeach
</div>
@endif

<div class="grid g-main">
  <div style="display:flex;flex-direction:column;gap:18px">
    @if ($lead->isTransmitted() && $lead->status !== 'perdu')
    <section class="card gold" id="devis">
      <div class="card-head"><div><div class="eyebrow">{{ $lead->quote_path ? 'Devis déposé le '.$lead->quote_sent_at?->format('d/m/Y') : 'Prochaine étape' }}</div><h2>{{ $lead->quote_path ? 'Le' : 'Envoyer le' }} <em>devis</em></h2></div>
        @if ($lead->quote_path)<a class="btn btn-sm" href="{{ route('dossier.quote.pdf', $lead) }}">@include('partials.icon', ['name' => 'file', 's' => 14]) Voir le PDF</a>@endif
      </div>
      <form method="POST" enctype="multipart/form-data" action="{{ route('dossier.quote', $lead) }}">
        @csrf
        <div class="form-grid">
          <label class="f">Montant total HT (€)<input class="input" type="number" step="0.01" min="1" name="amount_ht" value="{{ old('amount_ht', $lead->quote_amount_ht) }}" required></label>
          <label class="f">PDF du devis{{ $lead->quote_path ? ' (remplacer)' : '' }}<input class="input" type="file" name="pdf" accept="application/pdf" @if(!$lead->quote_path) required @endif></label>
        </div>
        <div class="section-title" style="margin-top:14px">Paiements du client</div>
        @if ($locked)
          <p class="small muted">Un virement a déjà été indiqué : l’échéancier ne peut plus être modifié.</p>
        @else
          <div id="schedule" style="display:flex;flex-direction:column;gap:8px;margin-top:6px">
            @foreach ($schedule as $i => $p)
              <div class="form-grid sched-row" style="grid-template-columns:1.2fr .6fr 1fr auto;align-items:end">
                <label class="f">Nom<input class="input" name="payments[{{ $i }}][label]" value="{{ $p['label'] }}" required></label>
                <label class="f">Part (%)<input class="input pct" type="number" step="0.01" min="1" max="100" name="payments[{{ $i }}][percent]" value="{{ $p['percent'] }}" required></label>
                <label class="f">Moment<select class="input" name="payments[{{ $i }}][timing]">@foreach (\App\Models\LeadPayment::TIMINGS as $k => $v)<option value="{{ $k }}" @selected($p['timing'] === $k)>{{ $v }}</option>@endforeach</select></label>
                <button type="button" class="btn btn-sm rm" aria-label="Retirer ce paiement">×</button>
              </div>
            @endforeach
          </div>
          <div class="actions" style="margin-top:8px"><button type="button" class="btn btn-sm" id="add-pay">+ Ajouter un paiement</button><span class="small" id="pct-total"></span></div>
        @endif
        <div class="actions" style="margin-top:14px"><button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'upload', 's' => 16]) Enregistrer le devis</button>
          @if ($lead->commission_rate > 0)<span class="small muted">Commission LEADEO : {{ pct($lead->commission_rate) }} du HT signé ({{ \App\Models\Lead::CATEGORIES[$lead->category] ?? '' }})</span>@endif
        </div>
      </form>

      @if ($lead->payments->count())
        <table class="table" style="margin-top:16px">
          <tr><th>Paiement</th><th>Moment</th><th class="num">Montant HT</th><th>Virement</th></tr>
          @foreach ($lead->payments as $p)
            <tr><td>{{ $p->label }} · {{ pct($p->percent) }}</td><td>{{ \App\Models\LeadPayment::TIMINGS[$p->timing] }}</td><td class="num">{{ euros($p->amountHt(), true) }}</td>
              <td>@if ($p->declared_at)<span class="badge ok">Indiqué le {{ $p->declared_at->format('d/m/Y') }}</span>@else
                <form method="POST" action="{{ route('dossier.payment', [$lead, $p]) }}">@csrf<button class="btn btn-sm" type="submit" title="Le client pourra l’indiquer lui-même depuis son espace (prochaine étape)">Virement reçu</button></form>@endif</td></tr>
          @endforeach
        </table>
      @endif
    </section>
    @endif

    <section class="card">
      <div class="card-head"><h2>Le <em>projet</em></h2></div>
      <dl class="dl">
        <dt>Travaux</dt><dd>{{ $lead->project_type ?: '—' }}</dd>
        <dt>Type de bien</dt><dd>{{ $lead->property_type ?: '—' }}</dd>
        <dt>Budget</dt><dd>{{ $lead->budget ?: '—' }}</dd>
        <dt>Début souhaité</dt><dd>{{ $lead->desired_start ?: '—' }}</dd>
        <dt>Montant estimé</dt><dd>{{ $lead->estimated_amount ? euros($lead->estimated_amount) : '—' }}</dd>
        <dt>Description</dt><dd>{!! nl2br(e($lead->description ?: '—')) !!}</dd>
      </dl>
      @if ($lead->leadeo_note)
        <div style="margin-top:14px;padding:14px;border-radius:14px;background:var(--gold-soft)"><b>Vérifié par LEADEO</b>@if($lead->transmitted_at) <span class="small muted">· {{ $lead->transmitted_at->format('d/m/Y à H:i') }}</span>@endif<p style="margin:6px 0 0">{!! nl2br(e($lead->leadeo_note)) !!}</p></div>
      @endif
      @if ($lead->brief)
        <details style="margin-top:14px"><summary class="small strong">Formulaire du site tel que rempli par le client</summary>
          <dl class="dl" style="margin-top:10px">@foreach ($lead->brief as $k => $v)<dt>{{ str_replace('_', ' ', $k) }}</dt><dd>{{ $v }}</dd>@endforeach</dl>
        </details>
      @endif
    </section>

    <section class="card">
      <div class="card-head"><div><div class="eyebrow">Daté, non modifiable</div><h2>Historique du <em>dossier</em></h2></div></div>
      <form method="POST" action="{{ route('dossier.note', $lead) }}" class="actions" style="margin-bottom:10px">@csrf
        <input class="input" name="note" placeholder="Ajouter une note (appel, visite, échange…)" required style="flex:1">
        <button class="btn btn-sm" type="submit">Ajouter</button>
      </form>
      <ul class="timeline">
        @foreach ($lead->events as $e)
          <li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->format('d/m/Y H:i') }}</time><span>{{ $e->description }}@if($e->user) <span class="muted">· {{ $e->user->name }}</span>@endif</span></li>
        @endforeach
      </ul>
    </section>
  </div>

  <aside style="display:flex;flex-direction:column;gap:18px">
    <section class="card">
      <h2 style="font-size:21px;margin-bottom:10px">Le client</h2>
      <dl class="dl" style="grid-template-columns:90px 1fr">
        <dt>Nom</dt><dd>{{ $lead->client_name }}</dd>
        <dt>Téléphone</dt><dd>@if($lead->client_phone)<a href="tel:{{ $lead->client_phone }}">{{ $lead->client_phone }}</a>@else — @endif</dd>
        <dt>E-mail</dt><dd style="word-break:break-all">{{ $lead->client_email ?: '—' }}</dd>
        <dt>Adresse</dt><dd>{{ trim($lead->address.' '.$lead->postal_code.' '.$lead->city) ?: '—' }}</dd>
      </dl>
    </section>
    <section class="card gold">
      <h2 style="font-size:21px;margin-bottom:10px">Origine et <em>commission</em></h2>
      <dl class="dl" style="grid-template-columns:90px 1fr">
        <dt>Source</dt><dd>{{ $lead->sourceLabel() }}</dd>
        @if ($lead->parent)<dt>Client LEADEO</dt><dd>{{ $lead->parent->client_name }}</dd>@endif
        <dt>Taux</dt><dd>{{ $lead->commission_rate !== null ? pct($lead->commission_rate) : '—' }}@if($lead->category) <span class="muted small">· {{ \App\Models\Lead::CATEGORIES[$lead->category] }}</span>@endif</dd>
        @if ($lead->transmitted_at)<dt>Transmis</dt><dd>{{ $lead->transmitted_at->format('d/m/Y à H:i') }}</dd>@endif
        @if ($lead->commission)
          <dt>Commission</dt><dd><b>{{ euros($lead->commission->amount, true) }}</b> · {{ \App\Models\Commission::STATUSES[$lead->commission->status] }}</dd>
          @if ($lead->commission->invoice_path)<dt>Facture</dt><dd><a href="{{ route('commission.invoice', $lead->commission) }}">Télécharger</a></dd>@endif
        @endif
      </dl>
    </section>
  </aside>
</div>

@if (!$locked && $lead->isTransmitted())
<script>
  (function () {
    const box = document.getElementById('schedule'); if (!box) return;
    const total = document.getElementById('pct-total');
    function renumber() {
      box.querySelectorAll('.sched-row').forEach((row, i) => row.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/payments\[\d+\]/, 'payments[' + i + ']')));
      const sum = [...box.querySelectorAll('.pct')].reduce((s, el) => s + (parseFloat(el.value) || 0), 0);
      total.textContent = 'Total : ' + sum.toLocaleString('fr-FR') + ' %';
      total.style.color = Math.abs(sum - 100) < 0.01 ? 'var(--ok)' : 'var(--brick)';
      document.getElementById('add-pay').hidden = box.children.length >= 4;
    }
    box.addEventListener('input', renumber);
    box.addEventListener('click', e => { if (e.target.closest('.rm') && box.children.length > 1) { e.target.closest('.sched-row').remove(); renumber(); } });
    document.getElementById('add-pay').addEventListener('click', () => {
      const clone = box.lastElementChild.cloneNode(true);
      clone.querySelector('.pct').value = ''; clone.querySelector('input').value = 'Paiement';
      box.appendChild(clone); renumber();
    });
    renumber();
  })();
</script>
@endif
@endsection
