-- Fahrer + Verein (Team) eindeutig: gleicher Name pro Verein nur einmal.
-- Vor bestehenden Duplikaten bereinigen, sonst schlägt der Index fehl.

ALTER TABLE personal
    ADD UNIQUE INDEX uq_personal_fahrer_team (Vorname, Nachname, VID);
