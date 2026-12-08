# GestionEmprunt : structure et guide

Ce guide décrit les routes et les fonctions présentes dans `GestionEmprunt/`, puis les relie aux dix besoins du document `Besoins_fondamentaux_application-1.pdf`.

## Démarrage local

Prérequis : PHP, Composer et l'extension PDO SQLite. Depuis ce dossier :

```bash
composer install
php runway migrate
composer start
```

Ouvrir `http://localhost:8000`. La base configurée par défaut est `database.sqlite`. Pour vérifier les routes, lancer `php runway routes`. Les données de `data-test.sql` sont réservées au développement local.

## Parcours de connexion

```mermaid
flowchart TD
    Browser[Navigateur] --> Home[GET / : DashboardController]
    Home --> LoginForm[Connexion]
    LoginForm -->|POST / + CSRF| Login[LoginController]
    Login -->|password_verify| User[(utilisateurs)]
    Login -->|succès, session régénérée| Dashboard[Accueil membre]
    Dashboard -->|POST /deconnexion + CSRF| Logout[LogoutController]
    Home --> Signup[GET/POST /inscription]
    Dashboard -->|role ADMIN| Admin[Administration]
```

Les mots de passe sont hachés en base et vérifiés avec `password_verify`. Les erreurs de connexion restent génériques. Après une connexion réussie, la session est régénérée. L'inscription valide les données côté serveur et protège le formulaire par CSRF.

## Pages et routes

| Route | Fonction | Accès |
|---|---|---|
| `GET /` | Connexion ou tableau de bord; filtres et pagination séparés pour objets et emprunts | Public / session membre |
| `POST /` | Connexion | CSRF valide |
| `POST /deconnexion` | Déconnexion | CSRF valide |
| `GET, POST /inscription` | Création de compte membre | Public |
| `GET, POST /ajouterobjet` | Ajouter un objet | Session membre |
| `GET, POST /emprunt` | Demander un objet disponible | Session membre |
| `GET /notifications` | Voir les demandes reçues | Session membre, demandes des objets détenus |
| `POST /notifications/{id}` | Accepter ou refuser une demande | Session membre, propriétaire vérifié, CSRF |
| `GET /admin.php` | Accueil admin | Session et rôle `ADMIN` vérifiés côté serveur |
| `GET /historique.php` | Historique des prêts et retours | Rôle `ADMIN` |
| `GET /liste.php` | Membres, objets et e-mails | Rôle `ADMIN` |
| `GET /filtre.php` | Filtrer les emprunts par personne, disponibilité et plage de dates | Rôle `ADMIN` |
| `GET /emprunte.php` | Redirection vers le formulaire `/emprunt` existant | Rôle `ADMIN` |
| `/posts`, `/api/posts` | Exemples du squelette FlightPHP | Démonstration |

Les listes du tableau de bord ont pagination et filtre de statut. L'historique admin présente une ligne par prêt; le schéma ne stocke pas de quantité, donc chaque ligne correspond à un objet. Les pages de liste admin ne sont pas encore paginées : ajouter la pagination SQL avant de les utiliser avec beaucoup de données.

## Organisation

```text
public/index.php                 # Entrée HTTP
public/assets/css/               # Styles des pages
public/assets/js/                # Comportements du navigateur, dont afficher/masquer
app/config/                      # Bootstrap, services et routes
app/Controller/                  # Actions HTTP et autorisation
app/Middleware/                  # En-têtes de sécurité
app/Model/                       # ActiveRecord et requêtes métier
app/Utils/                       # Configuration et connexion DB
app/views/                       # Pages PHP existantes et templates Twig
migrations/                      # Évolutions SQLite et MySQL
tests/Unit/                      # Tests PHPUnit
database.sqlite                  # Base locale de développement
STRUCTURE.md                     # Ce guide
```

Une requête suit le chemin `public/index.php` → `app/config/bootstrap.php` → middleware et routes → contrôleur → modèle/base → vue. Les routes sont déclarées dans `app/config/routes.php`; elles sont activées si la base est configurée. Les contrôleurs injectent les services Flight et ne doivent pas faire confiance aux rôles ou identifiants envoyés par le navigateur.

Pour que l'application fonctionne à la racine ou sous un sous-chemin, les pages assemblent liens, formulaires et ressources avec `Config::baseUrl()`. Toute nouvelle URL dans une vue doit suivre ce modèle, plutôt que commencer par `/`.

## Données

- `utilisateurs` : nom, e-mail, hash de mot de passe et rôle (`MEMBRE` ou `ADMIN`).
- `objets` : propriétaire, catégorie, statut et suppression logique.
- `prets` : objet, emprunteur, dates, état et état de notification.
- `categories` : catégories d'objets.
- `posts` : données de démonstration FlightPHP.

Les migrations sont versionnées dans `migrations/`. Les fichiers `.sql` sont pour SQLite et `.mysql.sql` pour MySQL. Ne pas modifier une migration déjà appliquée; ajouter une migration horodatée. `database.sqlite` inclut les colonnes d'état des notifications ajoutées par `20261208150000_add_loan_response_notifications.sql`.

## Suivi des dix besoins du PDF

| Besoin | État et prochaine étape |
|---|---|
| 1. Authentification | Inscription, connexion, déconnexion, CSRF et hachage présents. Mot de passe oublié, confirmation e-mail et limite de tentatives à ajouter. |
| 2. Autorisation | Rôle admin et accès aux pages admin contrôlés côté serveur; les prêts vérifient aussi la propriété. Continuer à protéger toute nouvelle route et API. |
| 3. Navigation | Navigation membre et admin présentes. Vérifier chaque nouveau lien et garder une page 404 métier à prévoir. |
| 4. Liste | Pagination et filtres du tableau de bord; filtres admin. Ajouter pagination aux longues listes admin. |
| 5. Détail | Prêts reliés à l'emprunteur et l'objet; une page de détail dédiée reste à créer. |
| 6. Formulaire | Validation serveur, erreurs, CSRF et conservation des champs non secrets présents sur inscription/emprunt. |
| 7. Suppression | Suppression logique d'objet prévue au schéma. Ajouter confirmation, journal d'action et restauration à l'interface. |
| 8. Tableau de bord | Résumé membre, listes filtrables et pagination; raccourcis admin disponibles. Ajouter des indicateurs admin agrégés si nécessaire. |
| 9. Profil | Langue et vérification e-mail prévues au schéma; écran profil et changement de mot de passe restent à faire. |
| 10. Retour utilisateur | Messages de succès/erreur et compteur de notifications présents. Ajouter un retour à chaque nouvelle action. |

### Compte admin de démonstration

L'accueil affiche les identifiants `admin@gmail.com` / `1234` comme demandé pour la démonstration. Ce mot de passe est faible et affiché publiquement; ne pas déployer ainsi. Le compte admin présent dans la base locale a actuellement un autre mot de passe enregistré. Pour rendre les identifiants affichés utilisables, créer/réinitialiser explicitement le compte dans la base de développement, puis retirer l'encart et utiliser un secret fort avant toute mise en ligne. La base conserve un hash, jamais le mot de passe en clair.

## Vérifications et tests

```bash
composer test
composer analyse
composer check
```

`composer check` exécute PHPUnit puis PHPStan. Si PHPStan échoue en ouvrant un socket local, essayer `vendor/bin/phpstan analyse --memory-limit=512M --debug`, qui désactive son mode parallèle.

Le conteneur Docker fourni utilise `php:8-alpine` sans installer `pdo_sqlite`; il faut ajouter cette extension avant d'y appliquer les migrations et de lancer l'application.
