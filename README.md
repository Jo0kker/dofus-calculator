# Dofus Calculator

Application web Laravel/Vue pour estimer les coûts de craft, suivre les prix des items et optimiser la rentabilité sur les serveurs Dofus.

## Fonctionnalités

- recherche globale avec suggestions et prix du serveur actif (`Ctrl K` ou `⌘ K`)
- catalogue en liste ou en inventaire, fiches et listes de courses par quantité
- calcul de coût de craft et estimation de rentabilité
- mise à jour et modération des prix par serveur
- favoris et espace personnel pour suivre les items utiles
- API JSON pour lire les données et soumettre des prix
- Bureau facultatif pour comparer les fiches et suivre des prix cibles

## Stack technique

- PHP 8.4 / Laravel 12
- Vue 3 + Inertia.js
- PostgreSQL
- Vite + Tailwind CSS
- Laravel Sanctum / Passport / Jetstream

## Démarrage rapide

### Option recommandée : Docker / Laravel Sail

1. Copiez l'environnement : `cp .env.example .env`
2. Installez les dépendances PHP : `composer install`
3. Installez les dépendances front : `yarn install --frozen-lockfile`
4. Démarrez l'environnement : `./vendor/bin/sail up -d`
5. Générez la clé d'application : `./vendor/bin/sail artisan key:generate`
6. Lancez les migrations : `./vendor/bin/sail artisan migrate`
7. Ouvrez l'application sur `http://localhost`

### Option locale

L’image de référence utilise PHP 8.4.29, Node.js 22.24.0, Composer 2 et Yarn Classic. La base du site est PostgreSQL.

1. `cp .env.example .env`
2. `composer install`
3. `yarn install --frozen-lockfile`
4. Configurez la base PostgreSQL dans `.env`
5. `php artisan key:generate`
6. `php artisan migrate`
7. `composer run dev`

## Import des données

Le projet inclut des commandes Artisan pour peupler les données Dofus :

- `php artisan dofus:import-servers`
- `php artisan dofus:import-recipes`
- `php artisan dofus:import --with-recipes`

## Validation locale

- Tests PHP avec `composer test`
- Tests des prix et des listes de courses avec `node --test tests/Frontend/*.test.js`
- Compilation du client et du rendu serveur avec `yarn build`
- Contrôle du formatage PHP avec `./vendor/bin/pint --test`

## API

Les routes API publiques sont disponibles sous `/api`.
La documentation OpenAPI peut être générée et consultée via Scramble selon la configuration du projet.

L’application mobile utilise OAuth2 Authorization Code avec PKCE. Le contrat d’intégration et les commandes de préparation sont décrits dans [docs/mobile-oauth.md](docs/mobile-oauth.md).

Les utilisateurs peuvent enregistrer leurs applications publiques depuis `/developer/applications`. Les règles de sécurité, PKCE, limites et outils de supervision sont décrits dans [docs/oauth-applications.md](docs/oauth-applications.md).

## Déploiement

Un push sur la branche `main` déclenche automatiquement le déploiement de l’application. Avant la mise en ligne, vérifier [la configuration du proxy, les secrets et la recette fonctionnelle](docs/refonte-marche.md). Chaque environnement OAuth utilise ses propres clés Passport et un client mobile public configuré avec son callback exact. Voir le [guide mobile](docs/mobile-oauth.md).

## Contribution

Les contributions sont les bienvenues. Merci de lire [CONTRIBUTING.md](CONTRIBUTING.md) avant d'ouvrir une issue ou une pull request.

## Sécurité

Pour signaler une vulnérabilité, consultez [SECURITY.md](SECURITY.md).

## Licence

Ce projet est distribué sous licence [MIT](LICENSE). Les polices [Rubik](public/licenses/rubik.txt) et [Barlow Condensed](public/licenses/barlow-condensed.txt) sont livrées avec leur licence SIL Open Font License.

## Mentions

Dofus est un MMORPG édité par Ankama. Ce projet communautaire n'est ni affilié, ni approuvé par Ankama.
