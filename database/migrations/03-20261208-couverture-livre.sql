-- Migration 03 : Couverture et rayon texte sur livre
ALTER TABLE livre ADD COLUMN couverture TEXT;
ALTER TABLE livre ADD COLUMN rayon TEXT;
