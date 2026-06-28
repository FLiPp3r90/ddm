-- Admin-Benutzer für den geschützten Backend-Bereich (/admin/)
-- Standard: Benutzer "admin", Passwort "changeme" — muss nach erstem Login geändert werden!

CREATE TABLE IF NOT EXISTS admin_users (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(64) NOT NULL UNIQUE,
    Email VARCHAR(255) NULL,
    PasswordHash VARCHAR(255) NOT NULL,
    MustChangePassword TINYINT(1) NOT NULL DEFAULT 0,
    LoginToken VARCHAR(64) NULL,
    LoginTokenExpires DATETIME NULL,
    Aktiv TINYINT(1) NOT NULL DEFAULT 1,
    ErstelltAm DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_token (LoginToken)
);

INSERT INTO admin_users (Username, PasswordHash, MustChangePassword)
SELECT 'admin', '$2y$10$O6IxbsUEJgtDnoup7MX9AuW9gGQXP.qAiX9z3Tg0qxjv3h/TvUR2q', 1
WHERE NOT EXISTS (SELECT 1 FROM admin_users WHERE Username = 'admin');
