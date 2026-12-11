ALTER TABLE utilisateurs ADD COLUMN notifications_active INTEGER NOT NULL DEFAULT 1 CHECK (notifications_active IN (0, 1));

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER REFERENCES utilisateurs(id),
    action TEXT NOT NULL CHECK (length(action) <= 80),
    objet_id INTEGER,
    details TEXT,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_journal_actions_date ON journal_actions (date_action DESC, id DESC);
