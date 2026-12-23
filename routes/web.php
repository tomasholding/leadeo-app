<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DemandeIntakeController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\Espace;
use App\Http\Controllers\Leadeo;
use Illuminate\Support\Facades\Route;

// Connexion
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'show'])->name('login');
    Route::post('/connexion', [LoginController::class, 'login'])->middleware('throttle:20,1');
});
Route::post('/deconnexion', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Formulaires des sites des artisans (sans connexion)
Route::post('/demande/{formKey}', [DemandeIntakeController::class, 'store'])
    ->middleware('throttle:30,1')->name('demande.store');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => auth()->user()->isArtisan()
        ? redirect()->route('espace.accueil')
        : redirect()->route('leadeo.dashboard'));

    // Dossier : partagé entre LEADEO et l'artisan, avec des droits différents
    Route::prefix('dossiers/{lead}')->name('dossier.')->controller(DossierController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/statut', 'status')->name('status');
        Route::post('/devis', 'quote')->name('quote');
        Route::get('/devis.pdf', 'quotePdf')->name('quote.pdf');
        Route::post('/paiements/{payment}', 'declarePayment')->name('payment');
        Route::post('/note', 'note')->name('note');
    });

    // Espace LEADEO (administrateur et commerciaux)
    Route::prefix('leadeo')->name('leadeo.')->middleware('role:staff')->group(function () {
        Route::get('/', [Leadeo\DashboardController::class, 'index'])->name('dashboard');

        Route::controller(Leadeo\DemandeController::class)->prefix('demandes')->name('demandes.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{lead}/transmettre', 'transmit')->name('transmit');
            Route::post('/{lead}/rappeler', 'callback')->name('callback');
            Route::post('/{lead}/ecarter', 'discard')->name('discard');
            Route::put('/{lead}', 'update')->name('update');
        });

        Route::get('/prospects', [Leadeo\ProspectController::class, 'index'])->name('prospects');

        Route::controller(Leadeo\TodoController::class)->prefix('todo')->name('todo.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/terminees/effacer', 'clearDone')->name('clear');
            Route::post('/listes', 'storeList')->name('lists.store');
            Route::put('/listes/{list}', 'updateList')->name('lists.update');
            Route::delete('/listes/{list}', 'destroyList')->name('lists.destroy');
            Route::put('/{todo}', 'update')->name('update');
            Route::post('/{todo}/cocher', 'toggle')->name('toggle');
            Route::delete('/{todo}', 'destroy')->name('destroy');
        });

        Route::controller(Leadeo\ArtisanController::class)->prefix('artisans')->name('artisans.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nouveau', 'create')->name('create')->middleware('role:admin');
            Route::post('/', 'store')->name('store')->middleware('role:admin');
            Route::get('/{artisan}', 'show')->name('show');
            Route::get('/{artisan}/modifier', 'edit')->name('edit');
            Route::put('/{artisan}', 'update')->name('update');
            Route::post('/{artisan}/lancement', 'launch')->name('launch');
            Route::post('/{artisan}/acces', 'createAccess')->name('access');
            Route::put('/{artisan}/acces/{user}', 'updateAccess')->name('access.update')->middleware('role:admin');
            Route::post('/{artisan}/acces/{user}/mot-de-passe', 'resetAccess')->name('access.reset')->middleware('role:admin');
            Route::get('/{artisan}/document/{type}', 'document')->name('document');
        });

        Route::controller(Leadeo\CommissionController::class)->prefix('commissions')->name('commissions.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{commission}/facture', 'uploadInvoice')->name('invoice');
            Route::post('/{commission}/reglee', 'markPaid')->name('paid');
        });

        Route::controller(Leadeo\PartnerController::class)->prefix('partenaires')->name('partenaires.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{partner}', 'update')->name('update');
        });

        Route::controller(Leadeo\TeamController::class)->prefix('equipe')->name('equipe.')->middleware('role:admin')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{user}', 'update')->name('update');
        });
    });

    // Facture de commission : LEADEO et l'artisan concerné
    Route::get('/commissions/{commission}/facture.pdf', [Leadeo\CommissionController::class, 'invoicePdf'])->name('commission.invoice');

    // Espace artisan
    Route::prefix('espace')->name('espace.')->middleware('role:artisan')->group(function () {
        Route::get('/', [Espace\HomeController::class, 'index'])->name('accueil');
        Route::get('/prospects', [Espace\ProspectController::class, 'index'])->name('prospects');
        Route::get('/chantiers/nouveau', [Espace\ChantierController::class, 'create'])->name('chantiers.create');
        Route::post('/chantiers', [Espace\ChantierController::class, 'store'])->name('chantiers.store');
    });

    Route::get('/mon-compte', [\App\Http\Controllers\AccountController::class, 'show'])->name('compte');
    Route::put('/mon-compte', [\App\Http\Controllers\AccountController::class, 'update'])->name('compte.update');
});
