-- Erweiterung admin_users: E-Mail, Pflicht-Passwortwechsel, Login-Link per Token
-- Nach schema_admin_users.sql ausführen (nur bei bestehender Installation ohne neue Spalten).

ALTER TABLE admin_users
    ADD COLUMN Email VARCHAR(255) NULL AFTER Username,
    ADD COLUMN MustChangePassword TINYINT(1) NOT NULL DEFAULT 0 AFTER PasswordHash,
    ADD COLUMN LoginToken VARCHAR(64) NULL AFTER MustChangePassword,
    ADD COLUMN LoginTokenExpires DATETIME NULL AFTER LoginToken;

ALTER TABLE admin_users ADD INDEX idx_login_token (LoginToken);

UPDATE admin_users
SET MustChangePassword = 1
WHERE Username = 'admin' AND MustChangePassword = 0;
