CREATE TABLE IF NOT EXISTS journal_suppression_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre_original INTEGER NOT NULL,
    titre TEXT NOT NULL,
    auteur TEXT,
    id_administrateur INTEGER,
    date_suppression TEXT NOT NULL,
    raison TEXT
);

CREATE INDEX IF NOT EXISTS idx_journal_suppression_livre_date
    ON journal_suppression_livre(date_suppression);
