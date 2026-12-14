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
| Autre établissement | admin@terrasse.test | « Bar La Terrasse » (test d'isolation) |

## Rôles
Hiérarchiques : admin > gérant > caissier (un rôle supérieur a les droits des inférieurs). Toutes les données sont filtrées par établissement (trait `BelongsToEstablishment`).

## Impression
`/imprimer/...` : reçu, bon de commande, reçu de paiement, clôture de caisse, ventes, paiements, inventaire, mouvements, statistiques. Formats 58 mm, 80 mm et A4 (`?format=58|80|a4`). Logo, en-tête, pied de page et mentions légales se règlent dans l'administration.

## Tests
```bash
php artisan test
```
