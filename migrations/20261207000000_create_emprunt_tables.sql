-- SQLite schema for the item-sharing and loan application.
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL CHECK (length(nom_complet) <= 120),
    email TEXT NOT NULL UNIQUE CHECK (length(email) <= 180),
    mot_de_passe_hash TEXT NOT NULL CHECK (length(mot_de_passe_hash) <= 255),
    role TEXT NOT NULL DEFAULT 'MEMBRE' CHECK (role IN ('MEMBRE', 'ADMIN')),
    email_verifie INTEGER NOT NULL DEFAULT 0 CHECK (email_verifie IN (0, 1)),
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (length(langue) <= 10),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE CHECK (length(nom) <= 80),
    est_active INTEGER NOT NULL DEFAULT 1 CHECK (est_active IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS objets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    proprietaire_id INTEGER NOT NULL REFERENCES utilisateurs(id),
    categorie_id INTEGER NOT NULL REFERENCES categories(id),
    titre TEXT NOT NULL CHECK (length(titre) <= 150),
    description TEXT,
    statut TEXT NOT NULL DEFAULT 'DISPONIBLE' CHECK (statut IN ('DISPONIBLE', 'EMPRUNTE', 'ARCHIVE')),
    supprime_le TEXT,
    supprime_par INTEGER REFERENCES utilisateurs(id),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS prets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    objet_id INTEGER NOT NULL REFERENCES objets(id),
    emprunteur_id INTEGER NOT NULL REFERENCES utilisateurs(id),
    statut TEXT NOT NULL DEFAULT 'EN_COURS' CHECK (statut IN ('EN_COURS', 'RENDU', 'ANNULE')),
    date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue TEXT,
    date_retour_effective TEXT,
    notes TEXT
);
