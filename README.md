# LEADEO · Espace commercial et espace artisan

Suivi de chaque demande, de son arrivée jusqu’au paiement de la commission.

## Étape 1 (cette version)

**Espace commercial** (vous et vos commerciaux)
- Tableau de bord : à traiter aujourd’hui, demandes à vérifier, commissions, vue par artisan.
- Demandes à vérifier : les formulaires des sites arrivent ici. Vous complétez le brief, vérifiez les doublons, puis transmettez à l’artisan avec le bon taux, ou vous écartez la demande.
- Prospects : le pipeline de tous vos artisans.
- Commissions en 3 listes : prévisionnel, à régler (dépôt de votre facture PDF, « marquer réglée »), archives.
- Artisans : création de l’espace, contrat, taux, décennale (facultative), lancement en 6 étapes, accès de l’artisan, adresse du formulaire.
- Partenaires : la rémunération n’est visible et modifiable que par l’administrateur.
- Équipe et accès : un commercial ne voit que les artisans qui lui sont confiés.

**Espace artisan**
- Accueil : à faire aujourd’hui, chiffres, chiffre d’affaires signé (ce mois, 12 mois, depuis le début), projets à chiffrer, commissions LEADEO avec la facture.
- Prospects en colonnes, fiche de chaque prospect, changement de statut.
- Dépôt du devis : PDF, total HT et échéancier (1 à 4 paiements, total 100 %).
- Ajouter un chantier : recommandation ou travaux sup. d’un client LEADEO (10 %), partenaire, ou son propre client (sans commission).

**Règles**
- Le taux est fixé à la transmission, d’après le contrat de l’artisan.
- Commission prévisionnelle dès qu’un devis existe ; « à régler » quand le devis est signé et que le 1er paiement est indiqué ; une commission réglée ne bouge plus.
- Chaque étape est datée dans l’historique du dossier, qui ne peut être ni modifié ni effacé.

## Prochaines étapes
- Espace client (devis, signature électronique par code e-mail, « j’ai effectué le virement », suivi).
- Espace partenaire.
- Relances automatiques par e-mail, agenda Google, messagerie.

## Essayer en local
```bash
composer install
cp .env.example .env   # puis DB_CONNECTION=sqlite et APP_ENV=local
php artisan key:generate
php artisan migrate --seed   # données fictives
php artisan serve
```
Comptes de démonstration (fictifs) : admin@leadeo.test, commercial@leadeo.test, artisan@leadeo.test, mot de passe `demo-leadeo`.

Tests : `php artisan test`

Installation sur Hostinger : voir [INSTALLATION.md](INSTALLATION.md).
Brancher le formulaire d’un site : voir [FORMULAIRES.md](FORMULAIRES.md).
