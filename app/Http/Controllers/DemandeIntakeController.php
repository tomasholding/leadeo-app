<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Services\LeadWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Reçoit les demandes des formulaires des sites des artisans.
 * Le site envoie le formulaire en POST vers /demande/{clé de l'artisan}.
 */
class DemandeIntakeController extends Controller
{
    /** Noms de champs acceptés pour chaque information (le premier trouvé l'emporte). */
    private const FIELDS = [
        'client_name' => ['nom_complet', 'name', 'nom', 'full_name'],
        'first_name' => ['prenom', 'first_name', 'firstname'],
        'client_phone' => ['telephone', 'tel', 'phone'],
        'client_email' => ['email', 'mail', 'courriel'],
        'address' => ['adresse', 'address'],
        'postal_code' => ['code_postal', 'cp', 'postal_code', 'zip'],
        'city' => ['ville', 'city', 'commune'],
        'property_type' => ['type_bien', 'bien', 'property_type'],
        'project_type' => ['besoins', 'travaux', 'type_travaux', 'projet', 'service'],
        'budget' => ['budget'],
        'desired_start' => ['debut', 'debut_travaux', 'delai', 'date_debut'],
        'description' => ['description', 'message', 'details', 'precisions'],
    ];

    public function store(Request $request, string $formKey, LeadWorkflow $workflow)
    {
        $artisan = Artisan::where('form_key', $formKey)->firstOrFail();

        // Piège à robots : ce champ caché doit rester vide.
        if (filled($request->input('website'))) {
            return $this->respond($request, true);
        }

        $raw = collect($request->except(['_token', 'website', 'redirect', 'source']))
            ->map(fn ($v) => is_array($v) ? implode(', ', Arr::flatten($v)) : (string) $v)
            ->map(fn ($v) => mb_substr(trim($v), 0, 2000))
            ->filter(fn ($v) => $v !== '')
            ->all();

        // « Téléphone », « telephone » ou « Telephone » : même champ.
        $normalized = collect($raw)->mapWithKeys(fn ($v, $k) => [\Illuminate\Support\Str::slug((string) $k, '_') => $v])->all();

        $data = [];
        foreach (self::FIELDS as $field => $keys) {
            foreach ($keys as $key) {
                if (isset($normalized[$key])) {
                    $data[$field] = $normalized[$key];
                    break;
                }
            }
        }

        $name = trim(($data['first_name'] ?? '').' '.($data['client_name'] ?? ''));
        unset($data['first_name']);
        if ($name === '' && empty($data['client_phone']) && empty($data['client_email'])) {
            return $this->respond($request, false, 'Merci d’indiquer votre nom et un moyen de vous joindre.');
        }

        $data['client_name'] = $name !== '' ? $name : 'Client sans nom';
        $data['brief'] = $raw;

        $source = in_array($request->input('source'), ['site', 'ads'], true) ? $request->input('source') : 'site';
        if ($request->filled('gclid') || $request->filled('utm_source') && str_contains(strtolower($request->input('utm_source')), 'google')) {
            $source = 'ads';
        }

        $workflow->intake($data, $artisan, $source);

        return $this->respond($request, true);
    }

    private function respond(Request $request, bool $ok, ?string $error = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => $ok, 'message' => $error], $ok ? 201 : 422);
        }

        $redirect = (string) $request->input('redirect');
        // Retour vers la page « merci » du site, seulement sur le site d'où vient le formulaire.
        $sameSite = parse_url($redirect, PHP_URL_HOST) !== null
            && parse_url($redirect, PHP_URL_HOST) === parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if ($ok && preg_match('#^https?://#i', $redirect) && $sameSite) {
            return redirect()->away($redirect);
        }

        return response()->view('demande-merci', ['ok' => $ok, 'error' => $error], $ok ? 200 : 422);
    }
}
