-- Migration 03: ajoute la couverture (chemin de l'image) a la table livre.
-- MySQL.

ALTER TABLE livre ADD COLUMN couverture VARCHAR(255) NULL;
