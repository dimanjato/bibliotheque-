CREATE TABLE emprunt_prolongation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_emprunt INTEGER NOT NULL,
    date_prolongation TEXT NOT NULL,
    ancienne_date_retour_prevue TEXT NOT NULL,
    nouvelle_date_retour_prevue TEXT NOT NULL,
    nombre_renouvellement INTEGER NOT NULL,
    notification_lue INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (id_emprunt) REFERENCES emprunt(id)
);

CREATE INDEX idx_emprunt_prolongation_notification
    ON emprunt_prolongation (notification_lue, id_emprunt);
