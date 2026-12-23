<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// Premier compte administrateur, à lancer une fois après l'installation.
Artisan::command('leadeo:admin {email} {name}', function (string $email, string $name) {
    $password = Str::password(14, symbols: false);
    $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'role' => 'admin', 'active' => true, 'password' => $password]);
    $this->info("Administrateur prêt : {$user->email}");
    $this->line("Mot de passe provisoire : {$password}");
    $this->line('Changez-le dans « Mon compte » après la première connexion.');
})->purpose('Créer ou réinitialiser un compte administrateur LEADEO');
