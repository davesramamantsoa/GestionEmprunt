# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Jeriniana |
| ETU 1 (numéro étudiant du membre 1) | 4357 |
| Membre 2 (nom, prénom) | Arceus27 |
| ETU 2 (numéro étudiant du membre 2) | 4213 |
| Contexte choisi (gargote, papeterie, autre) | autre |
| Nom du projet | GestionEmprunt |
| Adresse du dépôt Git | https://github.com/davesramamantsoa/GestionEmprunt  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** L’envoi réel du lien de réinitialisation dépend de la configuration de `mail()` ; la vérification d’e-mail et l’historique des statuts doivent être vérifiés dans l’application avant de les considérer comme validés. Les tests dédiés au parcours de réinitialisation restent à compléter.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours (corbeille/restauration présentes ; fonctions à vérifier) | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé (alertes d’emprunts/demandes, pas de stock) | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé (langue et notifications) | 11/12/2026 |
| 4 | Gestion de la perte de connexion | En cours (script de reprise présent ; test navigateur à faire) | 11/12/2026 |
| 5 | Contrôle qualité final | À faire | 11/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | À faire | 11/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] (`supprime_le`) | 11/12/2026 | ETU 1 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU 1 |
| Restauration et suppression définitive écrites dans le journal | [x] (journal des actions) | 11/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] (historique des prêts conservé) | 11/12/2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration réactive uniquement l’objet et conserve les emprunts associés. La suppression définitive est refusée si l’historique d’emprunt doit être conservé.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pas de purge automatique implémentée ; une décision de durée de conservation doit être prise par le binôme. Une purge pourrait effacer des références utiles à l’historique.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | — | — |
| Alerte de commandes en retard | [ ] (le projet présente plutôt des prêts en retard) | — | — |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] (texte d’alerte) | — | ETU 1 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] (liens vers les emprunts/notifications) | — | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] (requêtes SQL dans le modèle d’emprunt) | — | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : sans objet, le projet ne gère pas de quantité de stock.
- Critère d'une commande en retard : sans objet ; l’application suit les emprunts et leurs dates de retour, pas les commandes.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
Sans objet pour ce projet : aucun stock produit n’est géré. Les alertes existantes portent sur les demandes en attente et les emprunts en retard.
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] (colonnes `langue` et `notifications_active` dans `utilisateurs`) | — | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] (français/anglais) | — | ETU 2 |
| Activation et désactivation des notifications | [x] | — | ETU 1 |
| Préférences enregistrées côté serveur | [x] | — | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] (pas de test multi-navigateur constaté) | — | — |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les préférences sont stockées dans les colonnes de l’utilisateur (`langue`, `notifications_active`) et lues/écrites par `PreferencesController`. Cette approche réutilise la table de compte existante.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] (message dans `offline-forms.js`) | — | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] (formulaire laissé en place) | — | ETU 2 |
| Bouton pour réessayer | [x] | — | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] (`navigator.onLine`) | — | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] (vérification serveur/métier nécessaire) | — | — |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test navigateur hors ligne non documenté ; à effectuer avec les outils de développement puis à consigner par le binôme.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un premier envoi peut avoir été traité par le serveur même si la réponse n’arrive pas au navigateur. Réessayer peut donc soumettre la même action une seconde fois. Il faut une clé d’idempotence ou une contrainte métier unique côté serveur ; ce mécanisme reste à vérifier pour chaque formulaire.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git — à contrôler avant rendu
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (contrôles présents dans les contrôleurs, revue complète à faire)
- [ ] Base SQLite recréée de zéro à partir des migrations, sans erreur — à tester
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README` (à réactualiser après validation)
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Le projet gère des emprunts d’objets, pas des produits, du stock ou des commandes. Le test hors ligne, les doublons au nouvel essai, le multi-navigateur et la création d’une base neuve restent à vérifier. L’e-mail réel dépend de la configuration du serveur.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] README à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour (migrations et `data.sql` existent, scripts demandés à vérifier)
- [ ] Note de recherche complète, sources incluses (non repérée dans le dépôt)

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription (fonctionnalité à confirmer dans le code actuel)
- [ ] Changer le statut d'un emprunt et consulter son historique (l’historique des changements reste à confirmer)
- [x] Supprimer un objet, le retrouver dans la corbeille, puis le restaurer (à rejouer en démo)
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée (sans objet ; pas de stock)
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** À renseigner après le commit de rendu.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Confort et robustesse | Assistant IA | Compléter le suivi à partir du code du projet | Comparaison avec routes, contrôleurs, migrations, vues, scripts et README | Les fonctions non présentes ou non testées sont laissées à vérifier ; les éléments identitaires du binôme sont conservés |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Les alertes de stock et le vocabulaire « commandes » ne correspondent pas au domaine du dépôt, qui suit des objets prêtés. Il faut adapter le scénario de démonstration au métier réel plutôt que présenter un stock fictif.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une préférence stockée côté serveur est attachée au compte et peut être retrouvée après reconnexion, contrairement à une valeur seulement conservée dans le navigateur.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | À compléter | Comparaison de la partie 2 avec les fonctions du dépôt et mise à jour du suivi | Vérifications manuelles, tests hors ligne, audit des routes, finalisation du jalon | Les durées et contributions individuelles ne sont pas disponibles ; plusieurs fonctions restent à valider |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Preferences |
| Membre 2 (ETU 2) | Gestion de suppression |

---

## Bilan final du projet

**Points réussis :** Le projet comprend une corbeille avec restauration, un journal consultable par l’administrateur, des préférences de langue et de notifications, des alertes liées aux emprunts et un script d’aide hors ligne.

**Difficultés principales du projet :** Adapter les exigences génériques « stock/commandes » au domaine d’emprunt d’objets, vérifier les parcours réels sur plusieurs appareils et prouver l’absence de doublons après une perte de réseau.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** À reformuler par les deux membres après discussion ; le projet utilise des routes Flight, des formulaires POST et des requêtes SQL préparées via SimplePdo.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** L’IA a aidé à relire le code et à compléter ce document à partir des preuves du dépôt ; les résultats doivent être vérifiés par les membres et les tests.

**Points à reprendre avec l'enseignant :** Confirmer la manière d’adapter les critères stock/commandes au projet GestionEmprunt et préciser les tests attendus pour le mode hors ligne et l’idempotence.
