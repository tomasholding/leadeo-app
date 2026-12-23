# Installation sur Hostinger (Business Web Hosting)

Durée : environ 30 minutes la première fois. Tout se fait dans hPanel, puis dans le terminal SSH.

## 1. Dans hPanel

1. **Sous-domaine** : Domaines → Sous-domaines → créer `espace` (par exemple `espace.votredomaine.fr`).
2. **Base de données** : Bases de données → MySQL → créer une base, un utilisateur et un mot de passe. Notez les trois.
3. **PHP** : Avancé → Configuration PHP → choisir **PHP 8.3** (ou plus récent) pour ce sous-domaine.
4. **SSH** : Avancé → Accès SSH → activer, et noter la commande de connexion (`ssh -p 65002 u000000000@…`).
5. **SSL** : Sécurité → SSL → activer le certificat gratuit pour le sous-domaine.

## 2. En SSH

Connectez-vous avec la commande notée à l’étape 4, puis :

```bash
cd ~ && git clone https://github.com/tomasholding/leadeo-app.git
```

```bash
cd leadeo-app && composer install --no-dev --optimize-autoloader
```

```bash
cp .env.example .env && php artisan key:generate
```

Ouvrez ensuite le fichier `.env` (gestionnaire de fichiers de hPanel ou `nano .env`) et remplissez :
`APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

```bash
php artisan migrate --force
```

```bash
php artisan storage:link
```

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Créez votre compte administrateur (le mot de passe provisoire s’affiche) :

```bash
php artisan leadeo:admin votre@email.fr "Tomas"
```

Ouvrez `https://espace.votredomaine.fr` : la page de connexion s’affiche.

> Le fichier `.htaccess` à la racine renvoie tout vers le dossier `public`. Les fichiers sensibles (`.env`, code) ne sont pas accessibles depuis le navigateur.

## 3. Tâche planifiée (pour les relances, prochaine étape)

hPanel → Avancé → Tâches Cron → ajouter, toutes les minutes :

```
cd ~/domains/espace.votredomaine.fr/public_html && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Mises à jour automatiques

hPanel → Avancé → Tâches Cron → commande personnalisée, **toutes les 5 minutes** :

```
bash /home/u603695679/leadeo-app/scripts/deploy.sh >> /home/u603695679/leadeo-app/storage/logs/deploy.log 2>&1
```

Chaque nouvelle version poussée sur la branche `main` de GitHub est installée dans les 5 minutes (code, composants, base de données, caches). Le journal est dans `storage/logs/deploy.log`.

Mise à jour à la main, si besoin :

```bash
cd ~/leadeo-app && git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Sauvegardes

Hostinger sauvegarde le site et la base chaque semaine (chaque jour selon l’offre). Les devis et factures PDF sont dans `storage/app/private` : ils font partie de la sauvegarde du site.
