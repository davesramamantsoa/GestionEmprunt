ALTER TABLE utilisateurs ADD COLUMN notifications_active TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS journal_actions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id BIGINT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    objet_id BIGINT UNSIGNED NULL,
    details TEXT NULL,
    date_action TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_journal_actions_date (date_action, id),
    CONSTRAINT fk_journal_actions_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
