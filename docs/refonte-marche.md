# Marché, recettes et Bureau

Le site garde ses URL de catalogue et de fiches. Le Bureau reste facultatif. La refonte ne modifie pas le schéma de base de données.

## Lire les prix

L’accueil affiche les huit derniers prix HDV approuvés sur le serveur actif. Un clic sur le nom ouvre la fiche. Un clic sur le prix présente la comparaison à droite sur ordinateur et sous la ligne sur mobile. Les courbes utilisent jusqu’à douze relevés non rejetés des trente derniers jours. La fiche en détaille jusqu’à trente.

| Écran | Prix utilisé |
| --- | --- |
| Accueil, recherche, catalogue, suivi du Bureau | Prix public approuvé pour le serveur affiché |
| Fiche, favoris, rentabilité et liste d’achats | Prix personnel si ce mode a été choisi pour l’objet sur ce serveur. À défaut, prix public approuvé |
| Recette incomplète | Tout montant inconnu reste distinct de zéro. La liste peut afficher un sous-total sans annoncer d’économie |

Le prix affiché en tête de fiche est unitaire. Pour un craft qui produit plusieurs unités, la comparaison porte sur la quantité produite. Le mode **Optimisé** compare, pour chaque ingrédient, l’achat de la quantité requise et la fabrication en lots entiers. Il répète le calcul pour les sous-recettes. Il ne simule ni la revente des excédents, ni les taxes, ni un mélange d’achat et de fabrication pour un même besoin.

En mode **Manuel**, décochez les ingrédients que vous possédez. Le total indique ce qu’il reste à dépenser. L’onglet **Ressources** reprend le calcul actif et regroupe les lignes à acheter. Une liste détachée reprend la quantité et les exclusions au moment de son ouverture. Sa quantité peut ensuite changer indépendamment.

## Vérifier les parcours

1. Sur l’accueil, choisir un serveur puis chercher un objet avec `Ctrl K` ou `⌘ K`. Les suggestions commencent à deux caractères. Vérifier les accents avec `gelee` et les ligatures avec `oeil`. Les flèches et Entrée ouvrent le choix actif. La flèche jaune ouvre le catalogue complet.
2. Changer de serveur pendant la saisie. Vérifier le prix proposé, le résultat, la fiche et le retour navigateur. La priorité est le serveur du compte, puis la session, puis le premier serveur permanent actif. Aucun prix ne doit être emprunté à un autre serveur.
3. Vérifier les filtres par niveau, type et métier puis changer de page. Alterner entre Liste et Inventaire. Sur téléphone, tester aussi la recherche avec le clavier ouvert.
4. Sur une recette à plusieurs niveaux, augmenter la quantité, consulter le détail et comparer la liste de courses au montant du craft. Passer en manuel et décocher une ligne. Vérifier aussi un serveur sans prix.
5. Pour un compte connecté, activer **Bureau multi-fenêtres** dans le profil, ouvrir `/bureau` et chercher deux objets. Tester le changement de serveur, le suivi d’un prix, le zoom et la liste détachée. Sur petit écran, les outils s’ouvrent en pleine page.
6. Créer une clé API de lecture avec un compte de test, recharger la page, puis la révoquer. La valeur en clair doit disparaître après la création.

Les fenêtres et les objectifs de prix sont stockés localement par identifiant de compte. Les anciennes données du Bureau, communes à tous les comptes du navigateur, restent intactes. Elles ne sont pas importées automatiquement. Les favoris et prix personnels déjà en base restent disponibles.

## Avant de publier

Un push sur `main` lance le déploiement. Préparer les paramètres dans le gestionnaire de secrets de l’environnement cible avant de publier.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_NAME="Dofus Calculator"
APP_URL=https://dofus-calculator.fr
SESSION_SECURE_COOKIE=true
TELESCOPE_ENABLED=false
```

- Conserver la valeur existante de `APP_KEY`. Le démarrage Docker l’exige. Ne pas régénérer les clés au redémarrage.
- Conserver les clés Passport de l’environnement. Les fournir par `PASSPORT_PRIVATE_KEY` et `PASSPORT_PUBLIC_KEY` ou monter les fichiers `storage/oauth-private.key` et `storage/oauth-public.key` en lecture seule avec les droits du processus PHP. Les secrets, les bases SQLite et les artefacts locaux sont exclus du contexte de construction Docker. Vérifier aussi le [client mobile et son URL de retour](mobile-oauth.md).
- Renseigner `TRUSTED_PROXIES` avec les adresses ou les plages CIDR du proxy TLS réel, séparées par des virgules. La valeur de repli couvre les réseaux privés et la boucle locale. Réduire cette liste au réseau dédié et limiter l’accès au port HTTP du conteneur au proxy. Vérifier les URL HTTPS et l’adresse du visiteur derrière le proxy.
- Le nom de cookie par défaut devient `dofus-calculator-session`. Contrôler aussi `SESSION_COOKIE` si la variable est configurée. Un changement de nom impose une nouvelle connexion aux utilisateurs.
- Sauvegarder la base et conserver la référence de l’image précédente. Le point d’entrée lance les migrations en attente, y compris celles d’autres versions éventuelles. Les migrations touchées par cette branche ont uniquement été formatées.
- Si un script interne utilise le formulaire web `POST /api-tokens`, il doit lire le champ `token` dans une réponse JSON `201` avec `Cache-Control: private, no-store`. Cette valeur ne passe plus dans l’historique Inertia. Le contrat OAuth de l’application mobile reste distinct.

## Contrôles techniques

Après la configuration locale du fichier `.env` et de la clé de développement, exécuter les tests sur une base de test isolée. Avec la configuration fournie, la suite PHP utilise SQLite en mémoire, désactive le rendu serveur et crée ses propres clés Passport éphémères. Elle fonctionne avant la première compilation des ressources.

```sh
composer install
composer validate --no-check-publish
composer test
./vendor/bin/pint --test
composer audit --locked
yarn install --frozen-lockfile
node --test tests/Frontend/*.test.js
yarn audit --registry https://registry.npmjs.org
yarn build
docker build -t dofus-calculator:verification .
```

Yarn Classic signale que le module de typographie demande exactement `postcss-selector-parser@6.0.10`. Le champ `resolutions` impose la version corrigée `6.1.6`. Réexaminer ce remplacement lors de la prochaine mise à jour du module de typographie.

Le Dockerfile de référence utilise PHP 8.4.29 et Node.js 22.24.0. Le script `scripts/check-runtime-security.sh` contrôle les versions de l’image et de Nixpacks. Pour Nixpacks, confirmer les versions réellement fournies par le constructeur avant le déploiement. Le contrôle de syntaxe du modèle nginx ne valide pas toute la chaîne Nixpacks.

Après publication, vérifier depuis le point d’entrée public puis dans le conteneur.

```sh
curl -fsSI https://dofus-calculator.fr/ | grep -Ei '^(server|x-powered-by|content-security-policy|x-frame-options|x-content-type-options|referrer-policy|permissions-policy):'
nginx -t
php artisan inertia:check-ssr
```

- Dans le navigateur, contrôler le titre de l’onglet au chargement, puis après navigation vers une fiche. Il doit se terminer par **Dofus Calculator**. Dans la réponse HTTP, vérifier l’absence de `X-Powered-By` et de numéro de version nginx. Le proxy frontal peut ajouter ses propres en-têtes.
- Vérifier que les scripts Vite se chargent avec la politique CSP de la page, que le Bureau accepte les fenêtres de même origine et que les pages OAuth, l’aide et la documentation API fonctionnent. La [gestion du nonce par Vite](https://laravel.com/docs/12.x/vite#content-security-policy-csp-nonce) s’applique aux pages Inertia compilées.
- Vérifier les journaux du proxy séparément. Le format d’accès nginx livré avec l’application omet les paramètres, les segments profonds et le référent. L’API limite les paramètres enregistrés à une liste de valeurs scalaires. Les anciens journaux restent soumis à leur politique de conservation.
- Si un problème empêche la connexion ou le calcul, redéployer l’image précédente avec les mêmes secrets. Vérifier le serveur sélectionné, le rendu des fiches et le client mobile. Aucune migration inverse n’est liée à cette refonte.

## Mesure de la rentabilité

Sur une base PostgreSQL isolée, un compte connecté a demandé le classement d’un métier comportant 60 recettes synthétiques. Le contrôleur et la préparation de la réponse Inertia passent de 1 205 à 12 requêtes SQL. Les 50 recettes affichées gardent le même ordre, les mêmes coûts, revenus, bénéfices et marges. La mesure porte sur ce jeu de données. Le nombre de requêtes dépend notamment de la profondeur des recettes.
