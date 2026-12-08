-- Default active categories for the item-sharing form.
-- INSERT OR IGNORE keeps existing category names untouched.
INSERT OR IGNORE INTO categories (nom, est_active) VALUES
    ('Bricolage', 1),
    ('Maison', 1),
    ('Transport', 1),
    ('Cuisine', 1),
    ('Jardin', 1),
    ('Informatique', 1),
    ('Livres', 1),
    ('Loisirs', 1),
    ('Sport', 1),
    ('Divers', 1);