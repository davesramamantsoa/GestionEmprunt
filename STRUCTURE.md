# GestionEmprunt : structure et inscription

Ce guide décrit l'application actuelle en s'appuyant sur les dix besoins du document `Besoins_fondamentaux_application-1.pdf`. L'accueil contient maintenant le formulaire de connexion; l'inscription reste sur sa propre page. Les besoins non développés sont indiqués comme partiels ou à réaliser.

## Schéma de connexion

```mermaid
flowchart TD
    Browser[Navigateur] -->|GET /| Dashboard[DashboardController]
    Dashboard --> LoginForm[Formulaire sur accueil]
    Dashboard -->|crée| Token[Jeton CSRF en session]
    LoginForm -->|POST /| Login[LoginController]
    Login --> Validate{CSRF et identifiants valides ?}
    Validate -->|Non| Flash[Erreur générique en session]
    Flash --> RedirectHome[Redirection vers /]
    RedirectHome --> Dashboard
    Validate -->|Oui| Verify[password_verify]
    User[(SQLite : utilisateurs)] --> Verify
    Verify -->|OK| Regenerate[Régénère la session]
    Regenerate --> SetUser[Enregistre utilisateur_id]
    SetUser --> RedirectHome
    Dashboard -->|session active| Member[Tableau de bord du membre]
    Member -->|POST /deconnexion| Logout[LogoutController]
    Logout -->|CSRF valide, session effacée| RedirectHome
    LoginForm -->|Créer un compte| Signup[GET /inscription]
    LoginForm -->|Afficher/Masquer| Toggle[password-visibility.js]
```

La connexion utilise l'e-mail normalisé et `password_verify` contre le hash enregistré. Les identifiants incorrects partagent le même message pour ne pas révéler si une adresse existe. Une session valide est régénérée après la connexion; la déconnexion est une requête POST protégée par CSRF. L'inscription ne connecte pas automatiquement le membre.

## Écrans et routes existants

| Route | Écran ou réponse | État |
|---|---|---|
| `GET /` | Formulaire de connexion si visiteur; tableau de bord si connecté | Vérifie la session membre et n'affiche que les données associées à cet utilisateur |
| `POST /` | Vérification des identifiants | CSRF, email + hash, message générique en cas d'échec, régénération de session en cas de succès |
| `POST /deconnexion` | Déconnexion | CSRF requis; efface la session et retourne à l'accueil |
| `GET /inscription` | Formulaire d'inscription | Existe; formulaire HTML responsive |
| `POST /inscription` | Validation puis création d'un utilisateur | Existe; CSRF, validation, contrôle du doublon et hash du mot de passe |
| `GET /admin.php` | Page d'accueil de démonstration | Affiche uniquement « Hello »; reste indépendante de la connexion et n'est pas un espace d'administration protégé |
| `GET /posts` et `GET /posts/{id}` | Exemples de liste et détail Twig | Démo FlightPHP, pas une fonctionnalité métier d'emprunt |
| `GET /api/posts` et `GET /api/posts/{id}` | Exemples d'API JSON | Démo FlightPHP |

Les routes sont déclarées dans `app/config/routes.php` et ne sont enregistrées que si la base est activée. `HomeController` et `welcome.twig` sont présents mais ne sont pas reliés aux routes actuelles. Toutes les routes déclarées passent par `SecurityHeadersMiddleware`.

## Dix besoins du PDF : état du projet

| Besoin | État actuel dans GestionEmprunt |
|---|---|
| 1. Authentification | Inscription, connexion et déconnexion présentes; hash des mots de passe, CSRF, message d'erreur générique et régénération de session. Mot de passe oublié, vérification d'e-mail et limitation des tentatives restent à faire. |
| 2. Autorisation | Le schéma prévoit les rôles, mais les contrôles d'accès par rôle/propriété ne sont pas implémentés. |
| 3. Navigation | Accueil avec connexion, inscription, tableau de bord membre et exemples posts accessibles par route. Pas de page 404 métier dédiée; les liens « Ajouter un objet », « Emprunter » et « Notifications » restent indicatifs. |
| 4. Liste | Liste d'exemple pour les posts seulement. Pas de recherche, filtre, tri ou pagination des objets. |
| 5. Détail | Détail d'un post d'exemple seulement. Pas de page détail d'objet ou d'emprunt. |
| 6. Formulaire | Inscription avec validation navigateur et serveur, confirmation du mot de passe, conservation du nom/e-mail en cas d'erreur, protection CSRF et boutons de visibilité du mot de passe. |
| 7. Suppression | Pas d'écran ni d'action de suppression. Le modèle objet contient un champ de suppression logique, sans interface correspondante. |
| 8. Tableau de bord | Après connexion, la page d'accueil affiche les objets et emprunts associés à `utilisateur_id`; les fonctions de prêt et de gestion d'objet restent à développer. |
| 9. Profil et paramètres | Pas de page profil. Quelques champs de langue et vérification d'e-mail existent en base seulement. |
| 10. Retour utilisateur | Succès et erreurs sur l'inscription; pas de système global de notifications ou de chargement. |

## Organisation des fichiers

```text
GestionEmprunt/
├── public/
│   ├── index.php                       # Entrée HTTP
│   └── assets/
│       ├── css/inscription.css         # Style responsive du formulaire
│       └── js/password-visibility.js   # Boutons Afficher/Masquer
├── app/
│   ├── config/                         # Bootstrap, services, routes et config
│   ├── Controller/                     # Accueil, inscription, connexion, déconnexion et Hello
│   ├── Middleware/                     # En-têtes de sécurité
│   ├── Model/                          # Utilisateurs, objets, prêts et posts
│   ├── Utils/                          # Configuration et connexion à la base
│   └── views/                          # accueil.php, inscription.php et admin.twig
├── migrations/                         # Schéma SQLite/MySQL et tables métier
├── tests/Unit/                         # Tests PHPUnit
├── data-test.sql                       # Comptes, objets et prêts fictifs SQLite
└── STRUCTURE.md                        # Ce guide
```

## Données et base

La migration `migrations/20261207000000_create_emprunt_tables.sql` crée les tables `utilisateurs`, `categories`, `objets` et `prets`. Le squelette ajoute aussi la table de démonstration `posts`. Les fichiers `migrations/*.sql` ciblent SQLite; `*.mysql.sql` ciblent MySQL.

`data-test.sql` contient trois comptes fictifs, des catégories, des objets et deux prêts d'exemple. Le script est réexécutable sans dupliquer ces exemples. Les comptes ont tous le mot de passe de test `TestInscription123!`; le fichier SQL n'enregistre que son hash. Réserver ces comptes à une base locale de développement.

## Démarrer en local

Prérequis : PHP avec PDO SQLite (`pdo_sqlite`), Composer et les dépendances du dossier `vendor/`.

À exécuter depuis `GestionEmprunt/` :

```bash
composer install
php runway migrate
php -r '$pdo = new PDO("sqlite:database.sqlite"); $pdo->exec(file_get_contents("data-test.sql"));'
php -S localhost:8000 -t public
```

Ouvrir [http://localhost:8000/inscription](http://localhost:8000/inscription). Pour afficher les routes déclarées : `php runway routes`.

Ne pas importer `data-test.sql` dans une base de production. Le fichier `data.sql` existant décrit un schéma générique et n'est pas le jeu de données local SQLite.

## Vérifier inscription et connexion

1. Ouvrir `/inscription` et créer un utilisateur avec un mot de passe d'au moins 12 caractères et la confirmation identique.
2. Ouvrir `/` et se connecter avec l'adresse e-mail et le mot de passe de ce compte.
3. Vérifier qu'un mot de passe incorrect affiche le même message que pour une adresse inconnue et ne connecte personne.
4. Après connexion, vérifier le nom du membre et son tableau de bord; utiliser « Déconnexion » pour revenir au formulaire et pouvoir essayer un autre compte.
5. Cliquer sur « Afficher » puis « Masquer » dans le formulaire d'accueil pour contrôler la visibilité du mot de passe.
6. Exécuter `composer test`, `composer analyse` ou `composer check` pour les contrôles automatisés.

Pour les comptes fictifs de `data-test.sql`, le mot de passe est `TestInscription123!` (par exemple `alice.test@example.test`). La route `/admin.php` affiche toujours uniquement « Hello » et n'est pas reliée à l'authentification.

Le fichier `docker-compose.yml` utilise actuellement `php:8-alpine` sans installer `pdo_sqlite`. Il faut ajouter cette extension à l'image avant de lancer les migrations et l'application via Docker.