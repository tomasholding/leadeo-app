<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>{{ $ok ? 'Demande envoyée' : 'Demande incomplète' }}</title>
<style>body{font-family:system-ui,sans-serif;background:#f2f1ec;color:#042734;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0}div{background:#fff;padding:32px 36px;border-radius:20px;max-width:460px;text-align:center;box-shadow:0 8px 24px rgba(4,39,52,.08)}</style>
</head><body><div>
@if ($ok)
  <h1>Merci, votre demande est bien envoyée.</h1><p>Nous vous rappelons très rapidement.</p>
@else
  <h1>Il manque une information</h1><p>{{ $error }}</p><p><a href="javascript:history.back()">Revenir au formulaire</a></p>
@endif
</div></body></html>
