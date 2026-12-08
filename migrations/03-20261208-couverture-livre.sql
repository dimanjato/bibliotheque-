-- Migration 03: ajoute la couverture (chemin de l'image) a la table livre.
-- SQLite.

ALTER TABLE livre ADD COLUMN couverture TEXT;
