-- Rebuild the loans table so requests can wait for the owner's decision.
ALTER TABLE prets RENAME TO prets_legacy;

CREATE TABLE prets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    objet_id INTEGER NOT NULL REFERENCES objets(id),
    emprunteur_id INTEGER NOT NULL REFERENCES utilisateurs(id),
    statut TEXT NOT NULL DEFAULT 'EN_ATTENTE' CHECK (statut IN ('EN_ATTENTE', 'EN_COURS', 'RENDU', 'ANNULE')),
    date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue TEXT,
    date_retour_effective TEXT,
    notes TEXT
);

INSERT INTO prets (id, objet_id, emprunteur_id, statut, date_emprunt, date_retour_prevue, date_retour_effective, notes)
SELECT id, objet_id, emprunteur_id, statut, date_emprunt, date_retour_prevue, date_retour_effective, notes
FROM prets_legacy;

DROP TABLE prets_legacy;

CREATE INDEX idx_prets_object_status ON prets (objet_id, statut);
CREATE INDEX idx_prets_borrower_status ON prets (emprunteur_id, statut);
