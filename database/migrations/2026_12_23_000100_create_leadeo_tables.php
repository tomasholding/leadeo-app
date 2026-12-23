<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisans', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // raison sociale / nom commercial
            $table->string('trades')->nullable();         // métiers
            $table->string('city')->nullable();
            $table->string('zone')->nullable();           // zone d'intervention
            $table->string('siret', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('director_name')->nullable();
            $table->string('director_email')->nullable();
            $table->string('director_phone', 30)->nullable();
            $table->string('status')->default('lancement'); // discussion | lancement | actif | pause
            $table->decimal('rate_new', 5, 2)->default(18);
            $table->decimal('rate_followup', 5, 2)->default(10);
            $table->unsignedInteger('ads_budget')->nullable();
            $table->string('form_key', 40)->unique();       // clé du formulaire du site
            $table->string('logo_path')->nullable();
            $table->string('contract_path')->nullable();
            $table->date('contract_signed_at')->nullable();
            $table->string('decennale_status')->default('pas_encore'); // fournie | pas_encore | sans
            $table->string('decennale_insurer')->nullable();
            $table->date('decennale_until')->nullable();
            $table->string('decennale_path')->nullable();
            $table->date('shooting_at')->nullable();
            $table->json('launch_steps')->nullable();       // étapes de lancement cochées
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('commercial')->after('email'); // admin | commercial | artisan
            $table->foreignId('artisan_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('artisan_id');
            $table->boolean('active')->default(true)->after('phone');
        });

        // Commerciaux rattachés à un artisan (vue partagée)
        Schema::create('artisan_user', function (Blueprint $table) {
            $table->foreignId('artisan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['artisan_id', 'user_id']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('type')->nullable();            // architecte, agence, syndic...
            $table->string('profile')->default('transmet'); // transmet | pilote
            $table->boolean('is_paid')->default(false);    // visible par l'administrateur seul
            $table->decimal('pay_rate', 5, 2)->nullable(); // % du HT signé
            $table->timestamps();
        });

        Schema::create('artisan_partner', function (Blueprint $table) {
            $table->foreignId('artisan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->primary(['artisan_id', 'partner_id']);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique()->nullable();
            $table->foreignId('artisan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('status')->default('a_verifier');
            $table->string('source')->default('site');     // site | ads | partenaire | recommandation | travaux_sup | artisan | manuel
            $table->string('category')->nullable();        // nouveau_client | premier_partenaire | suivant | hors_commission
            $table->decimal('commission_rate', 5, 2)->nullable();
            // Client
            $table->string('client_name');
            $table->string('client_phone', 30)->nullable();
            $table->string('client_email')->nullable();
            $table->string('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city')->nullable();
            // Projet (brief)
            $table->string('project_type')->nullable();
            $table->string('property_type')->nullable();
            $table->string('budget')->nullable();
            $table->string('desired_start')->nullable();
            $table->text('description')->nullable();
            $table->json('brief')->nullable();             // champs bruts du formulaire
            $table->text('leadeo_note')->nullable();       // note de vérification pour l'artisan
            $table->unsignedInteger('estimated_amount')->nullable();
            // Vérification / transmission
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transmitted_at')->nullable();
            $table->string('discard_reason')->nullable();
            // Devis
            $table->decimal('quote_amount_ht', 12, 2)->nullable();
            $table->string('quote_path')->nullable();
            $table->timestamp('quote_sent_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('lost_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
            $table->index(['artisan_id', 'status']);
        });

        // Historique daté, jamais modifié ni effacé
        Schema::create('lead_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('description');
            $table->json('data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Échéancier des paiements du client
        Schema::create('lead_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('label');
            $table->decimal('percent', 5, 2);
            $table->string('timing');                      // signature | demarrage | mi_chantier | reception
            $table->timestamp('declared_at')->nullable();  // le client a indiqué son virement
            $table->foreignId('declared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('artisan_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_ht', 12, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('previsionnel'); // previsionnel | a_regler | regle
            $table->timestamp('due_at')->nullable();           // 1er acompte versé
            $table->string('invoice_path')->nullable();        // facture PDF de votre logiciel comptable
            $table->string('invoice_number')->nullable();
            $table->timestamp('invoice_uploaded_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('lead_payments');
        Schema::dropIfExists('lead_events');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('artisan_partner');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('artisan_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('artisan_id');
            $table->dropColumn(['role', 'phone', 'active']);
        });
        Schema::dropIfExists('artisans');
    }
};
