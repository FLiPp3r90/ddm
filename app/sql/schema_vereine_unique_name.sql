-- Vereinsname eindeutig.
-- Vor bestehenden Duplikaten bereinigen, sonst schlägt der Index fehl.

ALTER TABLE vereine
    ADD UNIQUE INDEX uq_vereine_name (Name);
