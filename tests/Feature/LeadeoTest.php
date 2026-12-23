<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Lead;
use App\Models\LeadEvent;
use App\Models\Partner;
use App\Models\User;
use App\Services\LeadWorkflow;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class LeadeoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $commercial;
    private User $artisanUser;
    private Artisan $hc;
    private Artisan $duval;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('email', 'admin@leadeo.test')->first();
        $this->commercial = User::where('email', 'commercial@leadeo.test')->first();
        $this->artisanUser = User::where('email', 'artisan@leadeo.test')->first();
        $this->hc = Artisan::where('name', 'H Concept')->first();
        $this->duval = Artisan::where('name', 'Duval Bâtiment')->first();
    }

    private function wf(): LeadWorkflow
    {
        return app(LeadWorkflow::class);
    }

    // Réception des formulaires

    public function test_le_formulaire_du_site_cree_une_demande_a_verifier(): void
    {
        $this->post('/demande/'.$this->hc->form_key, [
            'prenom' => 'Paul', 'nom' => 'Martin', 'telephone' => '06 11 22 33 44', 'email' => 'paul@example.com',
            'ville' => 'Bordeaux', 'besoins' => 'Salle de bain', 'budget' => '10 000 €', 'message' => 'Douche italienne',
        ])->assertOk()->assertSee('Merci');

        $lead = Lead::where('client_name', 'Paul Martin')->firstOrFail();
        $this->assertSame('a_verifier', $lead->status);
        $this->assertSame($this->hc->id, $lead->artisan_id);
        $this->assertNull($lead->transmitted_at);
        $this->assertSame('Douche italienne', $lead->description);
        $this->assertSame('Salle de bain', $lead->brief['besoins']);
        $this->assertSame('demande_recue', $lead->events()->first()->type);
    }

    public function test_le_formulaire_repond_en_json_et_ignore_les_robots(): void
    {
        $this->postJson('/demande/'.$this->hc->form_key, ['nom' => 'Robot', 'telephone' => '0600000000', 'website' => 'spam'])
            ->assertCreated();
        $this->assertDatabaseMissing('leads', ['client_name' => 'Robot']);

        $this->postJson('/demande/'.$this->hc->form_key, ['message' => 'sans contact'])->assertStatus(422);
        $this->postJson('/demande/cle-inconnue', ['nom' => 'X', 'telephone' => '06'])->assertNotFound();
    }

    public function test_les_libelles_avec_accents_sont_reconnus(): void
    {
        $this->postJson('/demande/'.$this->hc->form_key, ['Nom' => 'Mme Élise', 'Téléphone' => '0612', 'Message' => 'Bonjour'])->assertCreated();
        $lead = Lead::where('client_name', 'Mme Élise')->firstOrFail();
        $this->assertSame('0612', $lead->client_phone);
        $this->assertSame('Bonjour', $lead->description);
    }

    public function test_un_client_peut_etre_saisi_sans_artisan(): void
    {
        $this->actingAs($this->admin)->get(route('leadeo.demandes.index', ['nouveau' => 1]))->assertOk()->assertSee('Nouveau client');
        $this->actingAs($this->admin)->post(route('leadeo.demandes.store'), ['client_name' => 'Client Direct', 'source' => 'manuel'])->assertRedirect();
        $lead = Lead::where('client_name', 'Client Direct')->firstOrFail();
        $this->assertNull($lead->artisan_id);
        $this->assertSame('a_verifier', $lead->status);
        $this->actingAs($this->admin)->get(route('leadeo.demandes.index', ['id' => $lead->id]))->assertOk()->assertSee('Client Direct');
        // Pas encore attribuée : les commerciaux la voient aussi, pour la traiter.
        $this->actingAs($this->commercial)->get(route('leadeo.demandes.index'))->assertOk()->assertSee('Client Direct');
    }

    public function test_une_demande_google_ads_est_reconnue(): void
    {
        $this->postJson('/demande/'.$this->hc->form_key, ['nom' => 'Ads Client', 'telephone' => '0611', 'gclid' => 'abc'])->assertCreated();
        $this->assertSame('ads', Lead::where('client_name', 'Ads Client')->value('source'));
    }

    // Droits d'accès

    public function test_l_artisan_ne_voit_pas_les_demandes_non_verifiees_ni_les_autres_artisans(): void
    {
        $pending = Lead::where('client_name', 'M. Perrin')->first();      // H Concept, pas encore transmise
        $other = Lead::where('client_name', 'M. Perez')->first();         // Duval
        $own = Lead::where('client_name', 'M. Rey')->first();             // H Concept, transmise

        $this->actingAs($this->artisanUser)->get(route('dossier.show', $pending))->assertNotFound();
        $this->actingAs($this->artisanUser)->get(route('dossier.show', $other))->assertNotFound();
        $this->actingAs($this->artisanUser)->get(route('dossier.show', $own))->assertOk()->assertSee('M. Rey');
        $this->actingAs($this->artisanUser)->get(route('espace.prospects'))->assertOk()->assertDontSee('M. Perrin')->assertDontSee('M. Perez');
        $this->actingAs($this->artisanUser)->get(route('leadeo.dashboard'))->assertForbidden();
    }

    public function test_le_commercial_ne_voit_que_ses_artisans(): void
    {
        $hcLead = Lead::where('client_name', 'M. Rey')->first();
        $duvalLead = Lead::where('client_name', 'M. Perez')->first();

        $this->actingAs($this->commercial)->get(route('dossier.show', $hcLead))->assertNotFound();
        $this->actingAs($this->commercial)->get(route('dossier.show', $duvalLead))->assertOk();
        $this->actingAs($this->commercial)->get(route('leadeo.artisans.show', $this->hc))->assertNotFound();
        $this->actingAs($this->commercial)->get(route('leadeo.prospects'))->assertOk()->assertDontSee('M. Rey')->assertSee('M. Perez');
        $this->actingAs($this->commercial)->get(route('leadeo.commissions.index'))->assertOk()->assertDontSee('M. Lambert')->assertSee('M. Caillaud');
        $this->actingAs($this->commercial)->get(route('leadeo.equipe.index'))->assertForbidden();
        $this->actingAs($this->commercial)->get(route('leadeo.artisans.create'))->assertForbidden();
    }

    public function test_seul_l_administrateur_voit_la_remuneration_des_partenaires(): void
    {
        $this->actingAs($this->admin)->get(route('leadeo.partenaires.index'))->assertOk()->assertSee("5\u{00A0}% du HT");
        $this->actingAs($this->commercial)->get(route('leadeo.partenaires.index'))->assertOk()->assertDontSee('du HT</span>', false)->assertDontSee('Rémunération 🔒');

        // Un commercial ne peut pas la modifier, même en forçant le formulaire.
        $immo = Partner::where('name', 'Immo Chartrons')->first();
        $this->actingAs($this->commercial)->put(route('leadeo.partenaires.update', $immo), [
            'name' => 'Immo Chartrons', 'profile' => 'transmet', 'is_paid' => 0, 'pay_rate' => 50,
        ])->assertRedirect();
        $immo->refresh();
        $this->assertTrue($immo->is_paid);
        $this->assertEquals(5, (float) $immo->pay_rate);
        $this->assertArrayNotHasKey('pay_rate', $immo->toArray());
    }

    public function test_un_compte_desactive_ne_peut_plus_se_connecter(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('Se connecter');
        $this->commercial->update(['active' => false]);
        $this->post('/connexion', ['email' => 'commercial@leadeo.test', 'password' => 'demo-leadeo'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/connexion', ['email' => 'admin@leadeo.test', 'password' => 'demo-leadeo'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->admin);
    }

    // Commissions

    public function test_parcours_complet_d_une_commission(): void
    {
        $lead = $this->wf()->intake(['client_name' => 'Mme Test'], $this->hc, 'site');
        $this->actingAs($this->admin)->post(route('leadeo.demandes.transmit', $lead), ['artisan_id' => $this->hc->id, 'category' => 'nouveau_client'])->assertRedirect();
        $lead->refresh();
        $this->assertSame('nouveau', $lead->status);
        $this->assertEquals(18, (float) $lead->commission_rate);
        $this->assertNull($lead->commission);

        // L'artisan dépose son devis avec 2 paiements
        $this->actingAs($this->artisanUser)->post(route('dossier.quote', $lead), [
            'amount_ht' => 20000,
            'pdf' => UploadedFile::fake()->create('devis.pdf', 100, 'application/pdf'),
            'payments' => [
                ['label' => 'Acompte', 'percent' => 40, 'timing' => 'signature'],
                ['label' => 'Solde', 'percent' => 60, 'timing' => 'reception'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $lead->refresh();
        $this->assertSame('devis_envoye', $lead->status);
        $this->assertSame('previsionnel', $lead->commission->status);
        $this->assertEquals(3600, (float) $lead->commission->amount);
        $this->actingAs($this->artisanUser)->get(route('dossier.quote.pdf', $lead))->assertOk();

        // Signé : toujours prévisionnel tant que l'acompte n'est pas versé
        $this->actingAs($this->artisanUser)->post(route('dossier.status', $lead), ['status' => 'signe'])->assertRedirect();
        $lead->refresh();
        $this->assertNotNull($lead->signed_at);
        $this->assertSame('previsionnel', $lead->commission->status);

        // Le 1er virement indiqué suffit
        $first = $lead->payments->first();
        $this->actingAs($this->artisanUser)->post(route('dossier.payment', [$lead, $first]))->assertRedirect();
        $commission = $lead->commission()->first();
        $this->assertSame('a_regler', $commission->status);
        $this->assertNotNull($commission->due_at);

        // Facture déposée puis réglée
        $this->actingAs($this->admin)->post(route('leadeo.commissions.invoice', $commission), [
            'invoice' => UploadedFile::fake()->create('facture.pdf', 50, 'application/pdf'), 'invoice_number' => 'F-2026-12',
        ])->assertRedirect();
        $this->actingAs($this->artisanUser)->get(route('commission.invoice', $commission))->assertOk();
        $this->actingAs($this->admin)->post(route('leadeo.commissions.paid', $commission))->assertRedirect();
        $this->assertSame('regle', $commission->fresh()->status);

        // Une commission réglée n'est plus recalculée
        $this->wf()->saveQuote($lead->fresh(), 99999, null, [], $this->admin);
        $this->assertEquals(3600, (float) $commission->fresh()->amount);

        // Tout est dans l'historique
        $types = $lead->events()->pluck('type')->all();
        foreach (['demande_recue', 'transmis', 'devis', 'statut', 'paiement', 'facture', 'commission_reglee'] as $t) {
            $this->assertContains($t, $types);
        }
    }

    public function test_un_prospect_perdu_n_a_plus_de_commission_previsionnelle(): void
    {
        $rey = Lead::where('client_name', 'M. Rey')->first();
        $this->assertNotNull($rey->commission);
        $this->actingAs($this->artisanUser)->post(route('dossier.status', $rey), ['status' => 'perdu', 'reason' => 'Trop cher'])->assertRedirect();
        $this->assertNull($rey->fresh()->commission);
        $this->assertSame('Trop cher', $rey->fresh()->lost_reason);
    }

    public function test_les_paiements_doivent_faire_100_pourcent(): void
    {
        $lead = Lead::where('client_name', 'M. Dupuy')->first();
        $this->actingAs($this->artisanUser)->post(route('dossier.quote', $lead), [
            'amount_ht' => 10000,
            'pdf' => UploadedFile::fake()->create('devis.pdf', 10, 'application/pdf'),
            'payments' => [['label' => 'Acompte', 'percent' => 30, 'timing' => 'signature']],
        ])->assertSessionHasErrors('payments');
        $this->assertNull($lead->fresh()->quote_amount_ht);
    }

    public function test_chantier_ajoute_par_l_artisan_selon_la_source(): void
    {
        $lambert = Lead::where('client_name', 'M. Lambert')->first();

        $this->actingAs($this->artisanUser)->post(route('espace.chantiers.store'), [
            'source' => 'travaux_sup', 'parent_lead_id' => $lambert->id, 'client_name' => 'M. Lambert',
            'project_type' => 'Terrasse', 'status' => 'devis_a_faire',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $sup = Lead::where('project_type', 'Terrasse')->first();
        $this->assertSame('suivant', $sup->category);
        $this->assertEquals(10, (float) $sup->commission_rate);
        $this->assertNotNull($sup->transmitted_at);

        $this->actingAs($this->artisanUser)->post(route('espace.chantiers.store'), [
            'source' => 'artisan', 'client_name' => 'Voisin', 'project_type' => 'Portail', 'status' => 'contacte',
        ])->assertRedirect();
        $own = Lead::where('client_name', 'Voisin')->first();
        $this->wf()->saveQuote($own, 5000, null, [], $this->artisanUser);
        $this->assertNull($own->fresh()->commission);

        // Une recommandation doit citer un client LEADEO
        $this->actingAs($this->artisanUser)->post(route('espace.chantiers.store'), [
            'source' => 'recommandation', 'client_name' => 'X', 'project_type' => 'Y', 'status' => 'nouveau',
        ])->assertSessionHasErrors('parent_lead_id');

        // Et ce client doit être chez lui
        $duvalLead = Lead::where('client_name', 'M. Caillaud')->first();
        $this->actingAs($this->artisanUser)->post(route('espace.chantiers.store'), [
            'source' => 'recommandation', 'parent_lead_id' => $duvalLead->id, 'client_name' => 'X', 'project_type' => 'Y', 'status' => 'nouveau',
        ])->assertSessionHasErrors('parent_lead_id');
    }

    public function test_l_historique_ne_peut_pas_etre_modifie(): void
    {
        $event = LeadEvent::first();
        $this->expectException(LogicException::class);
        $event->update(['description' => 'falsifié']);
    }

    public function test_detection_des_doublons(): void
    {
        $a = $this->wf()->intake(['client_name' => 'A', 'client_phone' => '+33 6 12 34 56 78'], $this->hc, 'site');
        $b = $this->wf()->intake(['client_name' => 'B', 'client_phone' => '06.12.34.56.78'], $this->hc, 'site');
        $c = $this->wf()->intake(['client_name' => 'C', 'client_phone' => '06.12.34.56.78'], $this->duval, 'site');
        $this->assertTrue($this->wf()->duplicates($b)->contains($a));
        $this->assertFalse($this->wf()->duplicates($c)->contains($a));
    }

    // Toutes les pages s'affichent

    public function test_toutes_les_pages_s_affichent(): void
    {
        $lead = Lead::where('client_name', 'M. Lambert')->first();

        foreach ([
            route('leadeo.dashboard'), route('leadeo.demandes.index'), route('leadeo.demandes.index', ['vue' => 'transmises']),
            route('leadeo.prospects'), route('leadeo.prospects', ['perdus' => 1, 'q' => 'Rey']), route('leadeo.artisans.index'),
            route('leadeo.artisans.create'), route('leadeo.artisans.show', $this->hc), route('leadeo.artisans.edit', $this->hc),
            route('leadeo.commissions.index'), route('leadeo.partenaires.index'), route('leadeo.equipe.index'),
            route('dossier.show', $lead), route('compte'),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        foreach ([route('espace.accueil'), route('espace.accueil', ['periode' => 'mois']), route('espace.accueil', ['periode' => '12mois']),
            route('espace.prospects'), route('espace.prospects', ['source' => 'leadeo']), route('espace.chantiers.create'), route('dossier.show', $lead), route('compte')] as $url) {
            $this->actingAs($this->artisanUser)->get($url)->assertOk();
        }
        foreach ([route('leadeo.dashboard'), route('leadeo.demandes.index'), route('leadeo.artisans.index'), route('leadeo.commissions.index')] as $url) {
            $this->actingAs($this->commercial)->get($url)->assertOk();
        }
    }

    public function test_to_do_list_personnelle(): void
    {
        $this->actingAs($this->admin)->get(route('leadeo.todo.index'))->assertOk()->assertSee('Écrire une tâche');
        $this->post(route('leadeo.todo.lists.store'), ['name' => 'Communication'])->assertRedirect();
        $list = \App\Models\TodoList::where('name', 'Communication')->firstOrFail();
        $this->post(route('leadeo.todo.store'), ['text' => 'Poster sur LinkedIn', 'todo_list_id' => $list->id])->assertRedirect();
        $this->post(route('leadeo.todo.store'), ['text' => 'Imprimer les prospectus', 'due_date' => '2027-01-05']);
        $todo = \App\Models\Todo::where('text', 'Poster sur LinkedIn')->firstOrFail();
        $this->assertSame($list->id, $todo->todo_list_id);

        $this->put(route('leadeo.todo.update', $todo), ['text' => 'Poster 2 posts LinkedIn', 'todo_list_id' => $list->id]);
        $this->post(route('leadeo.todo.toggle', $todo));
        $this->assertNotNull($todo->fresh()->done_at);
        $this->get(route('leadeo.todo.index', ['liste' => $list->id]))->assertSee('Poster 2 posts LinkedIn')->assertDontSee('Imprimer les prospectus');
        $this->post(route('leadeo.todo.clear'));
        $this->assertNull($todo->fresh());

        // Personnelle : le commercial ne voit ni ne modifie les tâches de l'administrateur.
        $other = \App\Models\Todo::where('text', 'Imprimer les prospectus')->firstOrFail();
        $this->actingAs($this->commercial)->get(route('leadeo.todo.index'))->assertOk()->assertDontSee('Imprimer les prospectus');
        $this->post(route('leadeo.todo.toggle', $other))->assertNotFound();
        $this->delete(route('leadeo.todo.lists.destroy', $list))->assertNotFound();
        $this->post(route('leadeo.todo.store'), ['text' => 'Intrus', 'todo_list_id' => $list->id]);
        $this->assertNull(\App\Models\Todo::where('text', 'Intrus')->first()->todo_list_id);
        $this->actingAs($this->artisanUser)->get(route('leadeo.todo.index'))->assertForbidden();
    }

    public function test_changer_l_email_et_le_mot_de_passe_d_un_artisan(): void
    {
        $this->actingAs($this->admin)->put(route('leadeo.artisans.access.update', [$this->hc, $this->artisanUser]), [
            'name' => 'Harun Koroglou', 'email' => 'harun@exemple.test', 'active' => 1,
        ])->assertSessionHas('ok');
        $this->assertSame('harun@exemple.test', $this->artisanUser->fresh()->email);

        $this->actingAs($this->admin)->post(route('leadeo.artisans.access.reset', [$this->hc, $this->artisanUser]))->assertSessionHas('ok');
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'harun@exemple.test', 'password' => 'demo-leadeo'])->assertSessionHasErrors('email');

        // Un commercial ne peut pas toucher aux accès, ni un compte d'un autre artisan.
        $this->actingAs($this->commercial)->post(route('leadeo.artisans.access.reset', [$this->duval, $this->artisanUser]))->assertForbidden();
        $this->actingAs($this->admin)->post(route('leadeo.artisans.access.reset', [$this->duval, $this->artisanUser]))->assertNotFound();
        $this->actingAs($this->admin)->put(route('leadeo.artisans.access.update', [$this->hc, $this->artisanUser]), [
            'name' => 'X', 'email' => 'admin@leadeo.test',
        ])->assertSessionHasErrors('email');
    }

    public function test_creation_d_un_artisan_et_de_son_acces(): void
    {
        $this->actingAs($this->admin)->post(route('leadeo.artisans.store'), [
            'name' => 'Nouvel Artisan', 'status' => 'lancement', 'rate_new' => 18, 'rate_followup' => 10,
            'decennale_status' => 'fournie', 'decennale' => UploadedFile::fake()->create('decennale.pdf', 20, 'application/pdf'),
            'team' => [$this->commercial->id],
        ])->assertRedirect();
        $artisan = Artisan::where('name', 'Nouvel Artisan')->firstOrFail();
        $this->assertNotNull($artisan->decennale_path);
        $this->assertTrue($this->commercial->fresh()->canSeeArtisan($artisan->id));
        $this->assertSame(32, strlen($artisan->form_key));

        $this->actingAs($this->admin)->post(route('leadeo.artisans.access', $artisan), ['name' => 'Chef', 'email' => 'chef@exemple.test'])
            ->assertSessionHas('ok');
        $this->assertSame($artisan->id, User::where('email', 'chef@exemple.test')->value('artisan_id'));
    }
}
