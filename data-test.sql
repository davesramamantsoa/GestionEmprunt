-- Donnees fictives a importer apres `php runway migrate` dans une base locale.
-- Tous les comptes de test utilisent le mot de passe: TestInscription123!
-- Ce fichier ne contient que des hashes; ne pas reutiliser ces comptes en production.

PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO utilisateurs
    (nom_complet, email, mot_de_passe_hash, role, email_verifie, langue)
VALUES
    ('Alice Test', 'alice.test@example.test', '$2y$12$zb3jd.K0DABNOFB13jVUIOPPWaBc.V5JCK1nQb4NVR1rk8qlQVOYK', 'MEMBRE', 0, 'fr'),
    ('Bruno Test', 'bruno.test@example.test', '$2y$12$zb3jd.K0DABNOFB13jVUIOPPWaBc.V5JCK1nQb4NVR1rk8qlQVOYK', 'MEMBRE', 0, 'fr'),
    ('Chloe Test', 'chloe.test@example.test', '$2y$12$zb3jd.K0DABNOFB13jVUIOPPWaBc.V5JCK1nQb4NVR1rk8qlQVOYK', 'MEMBRE', 0, 'fr');

INSERT OR IGNORE INTO categories (nom) VALUES
    ('Bricolage'),
    ('Maison'),
    ('Transport');

INSERT INTO objets (proprietaire_id, categorie_id, titre, description, statut)
SELECT u.id, c.id, 'Perceuse de test', 'Objet fictif pour les essais locaux.', 'DISPONIBLE'
FROM utilisateurs u
JOIN categories c ON c.nom = 'Bricolage'
WHERE u.email = 'alice.test@example.test'
  AND NOT EXISTS (
      SELECT 1 FROM objets o
      WHERE o.proprietaire_id = u.id AND o.titre = 'Perceuse de test'
  );

INSERT INTO objets (proprietaire_id, categorie_id, titre, description, statut)
SELECT u.id, c.id, 'Projecteur de test', 'Objet fictif pour les essais locaux.', 'EMPRUNTE'
FROM utilisateurs u
JOIN categories c ON c.nom = 'Maison'
WHERE u.email = 'bruno.test@example.test'
  AND NOT EXISTS (
      SELECT 1 FROM objets o
      WHERE o.proprietaire_id = u.id AND o.titre = 'Projecteur de test'
  );

INSERT INTO objets (proprietaire_id, categorie_id, titre, description, statut)
SELECT u.id, c.id, 'Velo de test', 'Objet fictif pour les essais locaux.', 'DISPONIBLE'
FROM utilisateurs u
JOIN categories c ON c.nom = 'Transport'
WHERE u.email = 'chloe.test@example.test'
  AND NOT EXISTS (
      SELECT 1 FROM objets o
      WHERE o.proprietaire_id = u.id AND o.titre = 'Velo de test'
  );

INSERT INTO prets (objet_id, emprunteur_id, statut, date_emprunt, date_retour_prevue)
SELECT o.id, u.id, 'EN_COURS', datetime('now', '-2 days'), datetime('now', '+5 days')
FROM objets o
JOIN utilisateurs u ON u.email = 'alice.test@example.test'
WHERE o.titre = 'Projecteur de test'
  AND NOT EXISTS (
      SELECT 1 FROM prets p
      WHERE p.objet_id = o.id AND p.emprunteur_id = u.id AND p.statut = 'EN_COURS'
  );

INSERT INTO prets (objet_id, emprunteur_id, statut, date_emprunt, date_retour_effective)
SELECT o.id, u.id, 'RENDU', datetime('now', '-10 days'), datetime('now', '-3 days')
FROM objets o
JOIN utilisateurs u ON u.email = 'chloe.test@example.test'
WHERE o.titre = 'Perceuse de test'
  AND NOT EXISTS (
      SELECT 1 FROM prets p
      WHERE p.objet_id = o.id AND p.emprunteur_id = u.id AND p.statut = 'RENDU'
  );

COMMIT;