# TUTY POS

[![Tests](https://github.com/sethbelo/tuty-pos/actions/workflows/tests.yml/badge.svg)](https://github.com/sethbelo/tuty-pos/actions/workflows/tests.yml)

Caisse enregistreuse multi-établissement : Laravel 13, Livewire 4, Breeze (Volt), Flux UI, icônes Papicons, Chart.js.

## Installation

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # seulement si SQLite
php artisan migrate --seed
php artisan storage:link
```

Lancement : `php artisan serve` → http://127.0.0.1:8000, ou via MAMP (Apache démarré) → http://localhost:8888/tuty_app/public

### Base de données
Le `.env` local utilise **MySQL MAMP** (port 8889, root/root, base `tuty_pos` en utf8mb4) : MySQL doit être démarré dans MAMP.
Pour une nouvelle installation : créer la base `tuty_pos`, recopier le bloc MySQL dans `.env`, puis `php artisan migrate:fresh --seed`.
Pour revenir à SQLite : `DB_CONNECTION=sqlite` et commenter les autres lignes `DB_*`. Les tests utilisent toujours SQLite en mémoire.

## Comptes de démonstration (mot de passe : `password`)

| Rôle | E-mail | Espace |
|---|---|---|
| Administrateur | admin@tuty.test | tout + /admin/etablissement |
| Gérant | gerant@tuty.test | /gerant (tableau de bord, ventes, paiements, stock, salles, personnel, clôtures, rapports) |
| Caissière | caisse@tuty.test | /caisse (caisse déjà ouverte) |
| Caissier | caisse2@tuty.test | /caisse |
| Serveuse (Sarah) | code PIN `123456` | /service/code/le-baobab → écran serveurs |
| Cuisine | code PIN `654321` | /service/code/le-baobab → écran cuisine |
| Autre établissement | admin@terrasse.test | « Bar La Terrasse » (test d'isolation) |

## Rôles
Hiérarchiques : admin > gérant > caissier (un rôle supérieur a les droits des inférieurs). Toutes les données sont filtrées par établissement (trait `BelongsToEstablishment`).

Des permissions fines (`App\Enums\Permission` : remise, annulation, crédit, encaissement en devise, stock, rapports, personnel, taux de change, paramètres) s'ajoutent au rôle. Elles se règlent par rôle, et éventuellement par compte, dans **Paramètres › Utilisateurs & permissions**. On les vérifie avec `@can('pos.discount')` ou `$user->hasPermission(...)`.

## Paramètres (`/parametres`)
Page à onglets ; chacun n'apparaît qu'avec la permission correspondante (`?onglet=…`) :

| Onglet | Contenu |
|---|---|
| Établissement | identité, coordonnées, NIF/RCCM, logo |
| Devise & taux de change | devise principale (ISO), taxe ; devise secondaire (USD par défaut), cours manuel ou du marché, historique, affichage de l'équivalent et encaissement en devise |
| Utilisateurs & permissions | comptes (rôle, poste, permissions personnalisées) et grille des permissions par rôle |
| Reçus, factures & devis | tickets, préfixes et numérotation, conditions de paiement, coordonnées bancaires, validité des devis, signature |
| API & intégrations | API de change (par défaut open.er-api.com), Mobile Money, SMS, SMTP, webhook ; secrets chiffrés |
| Interface & thème | thème clair/sombre/auto, couleur d'accent, menu latéral ou barre supérieure, densité (par utilisateur) |
| Profil · Informations personnelles · Mot de passe | photo, poste, page d'accueil ; nom, e-mail, téléphone ; mot de passe |

Le taux des établissements en mode automatique est mis à jour chaque jour à 7 h par `php artisan tuty:taux-de-change`. Il faut que le planificateur tourne : `php artisan schedule:work`, ou une tâche cron qui lance `schedule:run`.

## Notifications push (cuisine et serveurs)

La cuisine reçoit une notification à chaque nouveau bon. Le serveur ou la serveuse reçoit une notification quand son bon est prêt ou refusé. Les notifications arrivent même quand l'application est fermée.

1. Créez les clés une fois par installation : `php artisan push:keys`. Les clés sont écrites dans `.env` sous `WEBPUSH_PUBLIC_KEY` et `WEBPUSH_PRIVATE_KEY`.
2. Sur chaque appareil, cliquez sur « Activer les notifications » en haut de l'écran cuisine ou de l'écran salle.

Les notifications ne fonctionnent qu'en HTTPS ou sur `localhost`. Elles marchent sur Chrome, Edge et Firefox (ordinateur et Android). Sur iPhone et iPad, Apple ne les autorise que pour une application installée sur l'écran d'accueil, ce que TUTY POS ne propose pas encore.

Sur un appareil partagé, les notifications suivent la personne connectée. « Changer d'utilisateur » les coupe pour la personne qui s'en va.

Si vous remplacez les clés, chaque appareil doit réactiver ses notifications.

## API de la caisse mobile (`/api/v1`)

L'application Flutter (dépôt séparé `Tuty_mobile`) utilise cette API. Authentification par jeton Sanctum : `Authorization: Bearer <jeton>`.

- `POST auth/login` (e-mail, mot de passe, nom de l'appareil) ou `POST auth/pin` (identifiant de l'établissement, code PIN) : renvoie le jeton, la personne, l'établissement et la session de caisse. Ces routes sont réservées au personnel de caisse et limitées à 5 essais par minute.
- `GET me`, `POST auth/logout`.
- `GET catalog`, `GET catalog/scan?code=…`, `GET floor`.
- `GET|POST cash-session`, `POST cash-session/close`.
- `GET orders?scope=open|today`, `POST orders` (table facultative), `GET orders/{id}`.
- Sur une commande : `POST|PATCH|DELETE orders/{id}/items…`, `PATCH …/guests`, `POST …/discount`, `POST …/kitchen`, `POST …/payments`, `POST …/cancel`.

L'API applique les mêmes règles que la caisse web : isolation par établissement, permissions (remise, annulation, devise secondaire) et session de caisse obligatoire pour encaisser.

## Impression
`/imprimer/...` : reçu, bon de commande, reçu de paiement, clôture de caisse, ventes, paiements, inventaire, mouvements, statistiques. Formats 58 mm, 80 mm et A4 (`?format=58|80|a4`). Factures (`/imprimer/facture/{commande}`) et devis (`/imprimer/devis/{commande}`) en A4. Logo, en-tête, pied de page, mentions et numérotation se règlent dans **Paramètres › Reçus, factures & devis**.

## Tests
```bash
php artisan test
```
