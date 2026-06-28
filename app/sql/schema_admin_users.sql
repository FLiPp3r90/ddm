-- Admin-Benutzer für den geschützten Backend-Bereich (/admin/)
-- Standard: Benutzer "admin", Passwort "changeme" — nach dem ersten Login ändern!

CREATE TABLE IF NOT EXISTS admin_users (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(64) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    Aktiv TINYINT(1) NOT NULL DEFAULT 1,
    ErstelltAm DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin_users (Username, PasswordHash)
SELECT 'admin', '$2y$10$O6IxbsUEJgtDnoup7MX9AuW9gGQXP.qAiX9z3Tg0qxjv3h/TvUR2q'
WHERE NOT EXISTS (SELECT 1 FROM admin_users WHERE Username = 'admin');
