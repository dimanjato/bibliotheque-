-- Activer les clés étrangères
PRAGMA foreign_keys = ON;

-- Supprimer les tables existantes
DROP TABLE IF EXISTS avis;
DROP TABLE IF EXISTS favori;
DROP TABLE IF EXISTS exemplaire;
DROP TABLE IF EXISTS livre_etat;
DROP TABLE IF EXISTS journal_suppression_livre;
DROP TABLE IF EXISTS auth_token;
DROP TABLE IF EXISTS emprunt_livre;
DROP TABLE IF EXISTS emprunt;
DROP TABLE IF EXISTS livre;
DROP TABLE IF EXISTS employer;
DROP TABLE IF EXISTS rayon;
DROP TABLE IF EXISTS poste;
DROP TABLE IF EXISTS editeur;
DROP TABLE IF EXISTS genre;
DROP TABLE IF EXISTS etat_livre;
DROP TABLE IF EXISTS categorie;
DROP TABLE IF EXISTS auteur;
DROP TABLE IF EXISTS utilisateur;
DROP TABLE IF EXISTS role;
DROP TABLE IF EXISTS emprunt_max;
DROP TABLE IF EXISTS parametre;
DROP TABLE IF EXISTS _migrations;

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

-- TABLE POSTE
CREATE TABLE poste (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- TABLE EMPLOYER
CREATE TABLE employer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL UNIQUE,
    matricule TEXT NOT NULL UNIQUE,
    id_poste INTEGER NOT NULL,
    date_embauche TEXT NOT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (id_poste) REFERENCES poste(id)
);

-- 3. TABLE AUTEUR
CREATE TABLE auteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT
);

-- 4. TABLE GENRE
CREATE TABLE genre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- 5. TABLE EDITEUR
CREATE TABLE editeur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- TABLE ETAT_LIVRE
CREATE TABLE etat_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- 6. TABLE LIVRE
CREATE TABLE livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    id_auteur INTEGER NOT NULL,
    annee_pub INTEGER,
    id_genre INTEGER NOT NULL,
    id_editeur INTEGER,
    resume TEXT,
    FOREIGN KEY (id_auteur) REFERENCES auteur(id),
    FOREIGN KEY (id_genre) REFERENCES genre(id),
    FOREIGN KEY (id_editeur) REFERENCES editeur(id)
);

-- 7. TABLE EMPRUNT
CREATE TABLE emprunt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    date_emp TEXT NOT NULL,
    date_retour_prevue TEXT NOT NULL,
    date_retour_effective TEXT,
    FOREIGN KEY (id_livre) REFERENCES livre(id),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

CREATE TABLE livre_etat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL REFERENCES livre(id),
    daty TEXT NOT NULL,
    id_etat INTEGER NOT NULL REFERENCES etat_livre(id),
    raison TEXT
);

CREATE TABLE journal_suppression_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre_original INTEGER NOT NULL,
    titre TEXT NOT NULL,
    auteur TEXT,
    id_administrateur INTEGER,
    date_suppression TEXT NOT NULL,
    raison TEXT
);

-- TABLE EMPRUNT_MAX
CREATE TABLE emprunt_max (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre INTEGER NOT NULL,
    date_update TEXT NOT NULL
);

-- Table de suivi des migrations
CREATE TABLE _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);
