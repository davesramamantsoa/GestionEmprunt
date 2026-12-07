-- 1. Utilisateurs (Membres et Admins)
CREATE TABLE utilisateurs (
    id                      SERIAL PRIMARY KEY, -- ou AUTO_INCREMENT en MySQL
    nom_complet             VARCHAR(120) NOT NULL,
    email                   VARCHAR(180) NOT NULL UNIQUE,
    mot_de_passe_hash       VARCHAR(255) NOT NULL, -- jamais en clair
    role                    VARCHAR(20)  NOT NULL DEFAULT 'MEMBRE', -- 'MEMBRE' ou 'ADMIN'
    email_verifie           BOOLEAN      NOT NULL DEFAULT FALSE,
    langue                  VARCHAR(10)  NOT NULL DEFAULT 'fr',
    date_creation           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Catégories (gérées par l'ADMIN)
CREATE TABLE categories (
    id                      SERIAL PRIMARY KEY,
    nom                     VARCHAR(80)  NOT NULL UNIQUE,
    est_active              BOOLEAN      NOT NULL DEFAULT TRUE, -- désactivation plutôt que casse des liens
    date_creation           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Objets mis en partage
CREATE TABLE objets (
    id                      SERIAL PRIMARY KEY,
    proprietaire_id         INT          NOT NULL REFERENCES utilisateurs(id),
    categorie_id            INT          NOT NULL REFERENCES categories(id),
    titre                   VARCHAR(150) NOT NULL,
    description             TEXT,
    statut                  VARCHAR(20)  NOT NULL DEFAULT 'DISPONIBLE', -- 'DISPONIBLE', 'EMPRUNTE', 'ARCHIVE'
    supprime_le             TIMESTAMP    NULL, -- suppression logique (corbeille)
    supprime_par            INT          NULL REFERENCES utilisateurs(id),
    date_creation           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 4. Prêts / Emprunts (sert aussi d'historique)
CREATE TABLE prets (
    id                      SERIAL PRIMARY KEY,
    objet_id                INT          NOT NULL REFERENCES objets(id),
    emprunteur_id           INT          NOT NULL REFERENCES utilisateurs(id),
    statut                  VARCHAR(20)  NOT NULL DEFAULT 'EN_COURS', -- 'EN_COURS', 'RENDU', 'ANNULE'
    date_emprunt            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue      TIMESTAMP    NULL,
    date_retour_effective   TIMESTAMP    NULL,
    notes                   TEXT
);