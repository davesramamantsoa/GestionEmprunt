# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Jeriniana |
| ETU 1 (numéro étudiant du membre 1) | 4357 |
| Membre 2 (user git) | Arceus27|
| ETU 2 (numéro étudiant du membre 2) | 4213 |
| Contexte choisi (gargote, papeterie, autre) | autre |
| Nom du projet | GestionEmprunt |
| Adresse du dépôt Git |https://github.com/davesramamantsoa/GestionEmprunt  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé (non présents dans le projet actuel)
- [ ] Tri, recherche et filtres fonctionnent côté serveur (filtres présents sur objets/emprunts ; recherche et tri à vérifier)
- [x] La suppression logique (`supprime_le`) est utilisée pour les objets
- [x] Tableau de bord et retours utilisateur présents ; profil à vérifier/compléter
- [ ] README présent ; vérifier/compléter `schema.sql` et `seed.sql` (le dépôt contient `data.sql`, `data-test.sql` et des migrations)

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le projet porte sur les objets et emprunts, pas sur les produits et commandes ; confirmer l’adéquation au sujet. Schéma et données sont dans les migrations et `data.sql`/`data-test.sql`, sans scripts `schema.sql`/`seed.sql` dédiés.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé (tests dédiés à compléter) | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | À faire | — |
| 3 | Journal des actions sensibles | À faire | — |
| 4 | Historique des changements de statut des commandes | À faire (commandes absentes ; emprunts ont des statuts) | — |
| 5 | Tests de sécurité de la partie 1 | En cours (scénarios dédiés à ajouter) | — |
| 6 | Jalon de la partie 1 | À faire | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] |  |  |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure, pour limiter la période d’utilisation d’un lien intercepté tout en laissant le temps de consulter l’e-mail.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 en base ; seule la valeur aléatoire brute est placée dans le lien, donc une fuite de la base ne livre pas directement un jeton utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé en mode debug (lien affiché après la demande), `mail()` en mode non-debug. Aucun serveur SMTP dédié n’est configuré dans le dépôt.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

L’expiration limite la durée pendant laquelle un lien intercepté peut fonctionner.  
L’usage unique empêche de réutiliser le lien après le changement du mot de passe.  
Après une réinitialisation réussie, les jetons de ce compte sont supprimés.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] (`email_verifie`, booléen existant) | — | — |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

À définir : le champ `email_verifie` existe, mais le parcours de vérification et une règle de limitation d’accès ne sont pas implémentés.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [x] | … |x |
| Changements de rôle enregistrés | [x] | x | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [x] | … | x |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| — | Aucun journal des actions sensibles n’a été trouvé dans le code actuel. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :** Aucune table d’historique dédiée n’a été trouvée. Le code utilise les statuts d’emprunt `EN_ATTENTE`, `EN_COURS`, `RENDU`, `ANNULE` et les statuts objet `DISPONIBLE`, `EMPRUNTE`, `ARCHIVE`. Formaliser les transitions avec l’enseignant avant de les considérer comme validées.

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| EN_ATTENTE | EN_COURS ou ANNULE (règle à confirmer) | Propriétaire de l’objet / système (à confirmer) |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Non testé dans une suite dédiée ; requête vérifie `expires_at > maintenant` |
| Jeton de réinitialisation déjà utilisé | Refusé | Non testé dans une suite dédiée ; suppression du jeton après succès prévue |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Texte générique prévu ; test dédié à ajouter |
| Plusieurs demandes rapprochées | Limite appliquée | Limite de 3 par compte sur une heure dans le code ; test dédié à ajouter |
| Accès au journal avec un compte non administrateur | Refus (403) | Écran de journal absent, donc non applicable à ce stade |
| Changement de statut non autorisé par un utilisateur | Refus | Tests existants sur les réponses d’emprunt ; scénario de sécurité dédié à compléter |

**Autres tests réalisés :** `composer test` : 38 tests réussis, 170 assertions (11/12/2026). `composer analyse` n’a pas pu démarrer : PHPStan échoue à ouvrir le socket local `127.0.0.1:0`.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible (à vérifier par le binôme)
- [ ] README à compléter pour la méthode d’envoi des e-mails et les comptes de démonstration
- [ ] `schema.sql` et `seed.sql` à créer ou synchroniser avec migrations et données existantes
- [x] Mot de passe oublié présent ; vérification de l’e-mail et journal restent à développer

**Adresse du dernier commit :** À renseigner par le binôme.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Mot de passe oublié | Assistant IA | Ajouter puis corriger le parcours de réinitialisation et aider à comprendre l’erreur de table manquante | `composer test` réussi ; migration appliquée avec `php runway migrate` ; PHPStan bloqué par le socket local | Le binôme a demandé la correction du lien après redirection et du bouton d’affichage ; tests dédiés au reset à compléter |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le premier parcours affichait le message de confirmation mais perdait le lien simulé lors de la redirection. Le problème a été repéré en suivant le parcours, puis le lien a été conservé temporairement dans la session.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | À compléter | Parcours mot de passe oublié, migrations SQLite/MySQL, styles et lien simulé corrigé ; PHPUnit lancé | Tests dédiés au reset, PHPStan, vérification visuelle et étapes 2 à 6 | PHPStan ne démarre pas dans l’environnement ; identité des membres à compléter |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | login |
| Membre 2 (ETU 2) | inscription |

---

## Bilan de la partie 1

**Points réussis :** Le projet dispose d’une authentification et d’un parcours de prêts d’objets. Le flux de mot de passe oublié a été ajouté avec jeton haché, expiration, invalidation et limitation des demandes.

**Difficultés principales :** La migration doit être appliquée à la base utilisée ; l’envoi réel dépend de la configuration serveur `mail()` ; les tests dédiés au reset et PHPStan restent à finaliser. La vérification d’e-mail et le journal ne sont pas développés.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** À reformuler par les deux membres après relecture : un lien de réinitialisation doit être imprévisible, temporaire, stocké sous forme hachée et invalidé après usage.

**Points à reprendre avec l'enseignant :** Confirmer l’adéquation du contexte du projet au sujet « commandes », décider des accès avant vérification e-mail et valider les transitions de statut métier.
