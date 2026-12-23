<?php

namespace Database\Seeders;

use App\Models\Artisan;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\User;
use App\Services\LeadWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Données fictives pour essayer l'outil en local. Aucun vrai client. */
class DemoSeeder extends Seeder
{
    public function run(LeadWorkflow $wf): void
    {
        $tomas = User::create(['name' => 'Tomas', 'email' => 'admin@leadeo.test', 'password' => 'demo-leadeo', 'role' => 'admin']);
        $jocelyn = User::create(['name' => 'Jocelyn', 'email' => 'commercial@leadeo.test', 'password' => 'demo-leadeo', 'role' => 'commercial']);

        $hc = Artisan::create([
            'name' => 'H Concept', 'trades' => 'Rénovation', 'city' => 'Bordeaux', 'zone' => 'Bordeaux Métropole',
            'director_name' => 'Harun Koroglou', 'status' => 'actif',
            'launch_steps' => array_keys(Artisan::LAUNCH_STEPS), 'decennale_status' => 'fournie',
        ]);
        $duval = Artisan::create([
            'name' => 'Duval Bâtiment', 'trades' => 'Maçonnerie, isolation', 'city' => 'Mérignac', 'status' => 'actif',
            'director_name' => 'M. Duval', 'launch_steps' => array_keys(Artisan::LAUNCH_STEPS),
        ]);
        $renov = Artisan::create([
            'name' => 'Rénov’Atlantique', 'trades' => 'Rénovation', 'city' => 'Pessac', 'status' => 'lancement',
            'launch_steps' => ['contrat'], 'shooting_at' => now()->addDays(13),
        ]);
        $hc->team()->sync([$tomas->id]);
        $duval->team()->sync([$tomas->id, $jocelyn->id]);
        $renov->team()->sync([$tomas->id, $jocelyn->id]);
        $jocelyn->assignedArtisans()->sync([$duval->id, $renov->id]);

        User::create(['name' => 'Harun Koroglou', 'email' => 'artisan@leadeo.test', 'password' => 'demo-leadeo', 'role' => 'artisan', 'artisan_id' => $hc->id]);

        $vidal = Partner::create(['name' => 'Atelier Lumière Architectes', 'contact_name' => 'Claire Vidal', 'type' => 'Architecte', 'profile' => 'pilote']);
        $immo = Partner::create(['name' => 'Immo Chartrons', 'contact_name' => 'Julien Marchand', 'type' => 'Agence immobilière', 'profile' => 'transmet', 'is_paid' => true, 'pay_rate' => 5]);
        $vidal->artisans()->sync([$hc->id]);
        $immo->artisans()->sync([$hc->id, $duval->id]);

        $make = function (Artisan $a, array $d, string $status, int $daysAgo, ?float $quote = null, string $cat = 'nouveau_client', array $paid = [], ?Partner $p = null) use ($wf, $tomas) {
            Carbon::setTestNow(now()->subDays($daysAgo + 2));
            $lead = $wf->intake($d + ['brief' => ['nom' => $d['client_name'], 'besoins' => $d['project_type'] ?? '']], $a, $p ? 'partenaire' : 'site', $tomas);
            if ($p) {
                $lead->update(['partner_id' => $p->id]);
            }
            $wf->transmit($lead, $a, $p ? 'premier_partenaire' : $cat, $tomas, 'Client joint par téléphone, projet confirmé.');
            Carbon::setTestNow(now()->addDay());
            if ($quote) {
                $wf->saveQuote($lead, $quote, null, [
                    ['label' => 'Acompte', 'percent' => 30, 'timing' => 'signature'],
                    ['label' => 'Situation', 'percent' => 40, 'timing' => 'mi_chantier'],
                    ['label' => 'Solde', 'percent' => 30, 'timing' => 'reception'],
                ], $tomas);
            }
            if (in_array($status, ['nouveau', 'contacte', 'visite', 'devis_a_faire'], true) || ($status === 'devis_envoye' && $quote)) {
                if ($lead->status !== $status) {
                    $wf->changeStatus($lead, $status, $tomas);
                }
            } else {
                $wf->changeStatus($lead, $status, $tomas);
            }
            foreach ($paid as $i) {
                $wf->declarePayment($lead->payments()->where('position', $i)->first(), $tomas);
            }
            Carbon::setTestNow();

            return $lead;
        };

        $make($hc, ['client_name' => 'Mme Morel', 'project_type' => 'Cuisine', 'city' => 'Le Bouscat', 'client_phone' => '06 00 00 00 01', 'estimated_amount' => 15000], 'nouveau', 0);
        $make($hc, ['client_name' => 'Famille Durand', 'project_type' => 'Rénovation complète', 'city' => 'Talence', 'estimated_amount' => 35000], 'contacte', 2, null, 'nouveau_client', [], $vidal);
        $make($hc, ['client_name' => 'M. Garcia', 'project_type' => 'Salle de bain', 'city' => 'Bègles', 'estimated_amount' => 12000], 'visite', 1);
        $make($hc, ['client_name' => 'M. Dupuy', 'project_type' => 'Extension 25 m²', 'city' => 'Pessac', 'estimated_amount' => 48000], 'devis_a_faire', 5);
        $make($hc, ['client_name' => 'M. Rey', 'project_type' => 'Rénovation T2', 'city' => 'Bordeaux'], 'devis_envoye', 4, 24800);
        $make($hc, ['client_name' => 'M. Lambert', 'project_type' => 'Salle de bain', 'city' => 'Bordeaux'], 'signe', 20, 13000, 'nouveau_client', [1]);
        $make($hc, ['client_name' => 'SCI Garonne', 'project_type' => 'Rénovation bureaux', 'city' => 'Bordeaux'], 'signe', 12, 16667, 'nouveau_client', [], $immo);
        $old = $make($hc, ['client_name' => 'Mme Girard', 'project_type' => 'Cuisine', 'city' => 'Mérignac'], 'signe', 90, 14000, 'nouveau_client', [1, 2, 3]);
        $old->commission->update(['status' => 'regle', 'paid_at' => now()->subDays(40)]);
        $make($duval, ['client_name' => 'M. Perez', 'project_type' => 'Ravalement', 'city' => 'Eysines'], 'contacte', 4);
        $make($duval, ['client_name' => 'M. Caillaud', 'project_type' => 'Isolation', 'city' => 'Le Haillan'], 'signe', 25, 7000, 'nouveau_client', [1]);

        // Demandes reçues des sites, à vérifier
        $wf->intake(['client_name' => 'M. Perrin', 'project_type' => 'Salle de bain', 'city' => 'Mérignac', 'budget' => '12 000 €', 'client_phone' => '06 00 00 00 02',
            'brief' => ['nom' => 'M. Perrin', 'telephone' => '06 00 00 00 02', 'type_bien' => 'Maison', 'besoins' => 'Salle de bain', 'budget' => '12 000 €', 'message' => 'Remplacer la baignoire par une douche à l’italienne.']], $hc, 'site');
        $wf->intake(['client_name' => 'Mme Caron', 'project_type' => 'Isolation combles', 'city' => 'Le Haillan', 'budget' => '9 000 €'], $duval, 'ads');
    }
}
