# Brancher le formulaire d’un site

Chaque artisan a sa propre adresse de réception, visible dans **Artisans → (l’artisan) → Accès et formulaire** :

```
https://espace.votredomaine.fr/demande/CLÉ-DE-L-ARTISAN
```

Toute demande envoyée à cette adresse arrive dans **Demandes à vérifier**, rattachée à l’artisan, avec tous les champs du formulaire.

## Noms de champs reconnus

| Information | Noms acceptés |
|---|---|
| Nom | `nom`, `name`, `nom_complet` (+ `prenom`) |
| Téléphone | `telephone`, `tel`, `phone` |
| E-mail | `email`, `mail` |
| Adresse, code postal, ville | `adresse`, `code_postal`, `ville` |
| Type de bien | `type_bien` |
| Travaux | `besoins`, `travaux`, `projet`, `service` |
| Budget | `budget` |
| Début souhaité | `debut`, `delai` |
| Description | `message`, `description`, `details` |

Les autres champs sont gardés tels quels dans le dossier (« Formulaire reçu tel quel »).
Si l’URL contient `gclid` ou `utm_source=google`, la demande est marquée **Google Ads**.

## WordPress avec Elementor

Dans le formulaire : **Actions après l’envoi → Webhook**, collez l’adresse de l’artisan. Donnez aux champs les identifiants (ou libellés) du tableau ci-dessus. Majuscules et accents ne comptent pas : « Téléphone » vaut `telephone`. Gardez aussi l’action e-mail le temps de vérifier que tout arrive.

## Formulaire HTML simple

```html
<form method="POST" action="https://espace.votredomaine.fr/demande/CLÉ-DE-L-ARTISAN">
  <input name="nom" required>
  <input name="telephone" required>
  <input name="email" type="email">
  <input name="ville">
  <textarea name="message"></textarea>
  <!-- Piège à robots : ne pas remplir, ne pas afficher -->
  <input name="website" style="display:none" tabindex="-1" autocomplete="off">
  <!-- Page de remerciement du site -->
  <input type="hidden" name="redirect" value="https://www.site-artisan.fr/merci">
  <button>Envoyer</button>
</form>
```

En JavaScript (`fetch` avec l’en-tête `Accept: application/json`), la réponse est `{"ok": true}`.
