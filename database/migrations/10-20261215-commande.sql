CREATE TABLE commandes (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    client   TEXT NOT NULL,
    montant  INTEGER NOT NULL,       -- en Ariary
    statut   TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL           -- 'AAAA-MM-JJ'
);