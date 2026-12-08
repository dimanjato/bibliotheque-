-- Activer les clés étrangères
PRAGMA foreign_keys = ON;

-- Supprimer les tables existantes (des tables enfants vers les tables parents)
DROP TABLE IF EXISTS emprunt_livre;
DROP TABLE IF EXISTS emprunt;
DROP TABLE IF EXISTS livre;
DROP TABLE IF EXISTS employer;
DROP TABLE IF EXISTS poste;
DROP TABLE IF EXISTS utilisateur;
DROP TABLE IF EXISTS editeur;
DROP TABLE IF EXISTS genre;
DROP TABLE IF EXISTS auteur;
DROP TABLE IF EXISTS role;
DROP TABLE IF EXISTS emprunt_max;
DROP TABLE IF EXISTS etat_livre;

-- 1. TABLE ROLE
CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- 2. TABLE UTILISATEUR
CREATE TABLE utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    pwd_hash TEXT NOT NULL,
    id_role INTEGER NOT NULL,
    FOREIGN KEY (id_role) REFERENCES role(id)
);

-- 3. TABLE POSTE
CREATE TABLE poste (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- 4. TABLE EMPLOYER
CREATE TABLE employer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL UNIQUE,
    matricule TEXT NOT NULL UNIQUE,
    id_poste INTEGER NOT NULL,
    date_embauche TEXT NOT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (id_poste) REFERENCES poste(id)
);

-- 5. TABLE AUTEUR
CREATE TABLE auteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT
);

-- 6. TABLE GENRE
CREATE TABLE genre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- 7. TABLE EDITEUR
CREATE TABLE editeur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- 8. TABLE ETAT_LIVRE
CREATE TABLE etat_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- 9. TABLE LIVRE
CREATE TABLE livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    id_auteur INTEGER NOT NULL,
    annee_pub INTEGER,
    id_genre INTEGER NOT NULL,
    id_editeur INTEGER,
    id_etat INTEGER NOT NULL,
    resume TEXT,
    FOREIGN KEY (id_auteur) REFERENCES auteur(id),
    FOREIGN KEY (id_genre) REFERENCES genre(id),
    FOREIGN KEY (id_editeur) REFERENCES editeur(id),
    FOREIGN KEY (id_etat) REFERENCES etat_livre(id)
);

-- 10. TABLE EMPRUNT
CREATE TABLE emprunt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    date_emp TEXT NOT NULL,
    date_retour_prevue TEXT NOT NULL,
    date_retour_effective TEXT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

-- 11. TABLE EMPRUNT_LIVRE (table de jointure)
CREATE TABLE emprunt_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    id_emprunt INTEGER NOT NULL,
    FOREIGN KEY (id_livre) REFERENCES livre(id),
    FOREIGN KEY (id_emprunt) REFERENCES emprunt(id)
);

-- 12. TABLE EMPRUNT_MAX (règle de quota d'emprunt)
CREATE TABLE emprunt_max (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre INTEGER NOT NULL,
    date_update TEXT NOT NULL
);