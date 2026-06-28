-- Rennteam (Verein) kann aktiv/inaktiv gesetzt werden.
-- Inaktive Teams erscheinen nicht bei der Fahrer-Zuordnung (bestehende Zuordnung bleibt sichtbar).

ALTER TABLE vereine
    ADD COLUMN Aktiv TINYINT(1) NOT NULL DEFAULT 1 AFTER Name;
