# DDM Rennverwaltung

Webbasierte Rennverwaltung für die DDM-Serie: Fahrer, Vereine und Rennorte pflegen, Rennergebnisse erfassen, Saison- und Gesamtwertungen anzeigen.

Gebaut mit **PHP 8+** und **MySQL 8** — ohne Framework, leicht auf LAMP oder Docker zu betreiben.

---

## Features

| Bereich | Funktion |
|---------|----------|
| **Stammdaten** | Fahrer (`personal`), Vereine/Rennteams (`vereine`, aktiv/inaktiv), Rennorte (`rennorte`) |
| **Rennen** | Termine anlegen, bearbeiten, als abgeschlossen markieren |
| **Ergebnisse** | Zeiten (MM:SS:MI), Reifenstrafe, DNF; automatische Platzierung und Punkte |
| **Gesamtwertung** | Saisonwertung nach abgeschlossenen Rennen, Jahr wählbar |
| **Ewige Wertung** | Langzeit-Ranking inkl. Meister-/Vize-/Bronze-Titel; Suche, Sortierung und PDF in WordPress |
| **Saisons** | Saison abschließen → Titel zählen in der ewigen Wertung |
| **Admin-Backend** | Geschützter Bereich unter `/admin/` mit Login, Benutzerverwaltung und DDM-Branding |
| **JSON-API** | Read-only Endpunkte unter `/api/v1/` für externe Einbindung (inkl. PDF-Export) |
| **WordPress** | Shortcodes für Tabellen-Ansichten mit Logo, Filtern und Sortierung (optional via Docker) |

---

## Tech-Stack

- **PHP 8.2** (Apache im Docker-Container, nginx + PHP-FPM beim Hoster, oder eingebauter Dev-Server)
- **MySQL 8**
- **Bootstrap 5** + gemeinsames Theme (`app/includes/theme.css`)
- **dompdf** (PDF-Export der Ewigen Wertung, `composer install` in `app/`)
- **WordPress 6.7** (optional, Port 8081) mit MU-Plugin `wordpress/mu-plugins/ddm-api.php`
- **Docker Compose** — MySQL, DDM-App (Apache), WordPress, phpMyAdmin, Portainer

---

## Architektur

```
ddm/
├── config.php              # Zentrale Konfiguration (DB, Mail, Umgebung) — NICHT im Webroot
├── config.example.php      # Vorlage für lokale Einrichtung
├── config.docker.php       # Konfiguration für Docker-Compose
├── scripts/
│   └── deploy.sh           # Deployment ins Ziel-Webroot (--docroot)
├── app/                    # Webroot
│   ├── .htaccess           # Zugriffsschutz (Apache)
│   ├── assets/             # Logo u. a. (ddm-logo.png)
│   ├── index.php           # Weiterleitung zum Admin-Login
│   ├── admin/              # Geschütztes Backend (Login erforderlich)
│   ├── api/v1/             # JSON-API (öffentlich, read-only)
│   ├── includes/           # Shared Logic, Auth, Scoring, Theme
│   └── sql/                # Schema-Migrationen
├── docker/
│   ├── ddm/Dockerfile      # PHP 8.2 + Apache
│   └── nginx/ddm-app.conf.example  # Entsprechung zu .htaccess für nginx
├── wordpress/mu-plugins/   # WordPress-Shortcodes, CSS, Logo (assets/)
└── docker-compose.yml
```

**Trennung öffentlich / admin**

- **Öffentlich:** JSON-API unter `/api/v1/` (read-only, für WordPress u. a.)
- **Admin (Login):** Wertungen, Stammdaten, Ergebniserfassung, Saisonabschluss, Benutzerverwaltung

---

## Quick Start (Docker)

Gesamte Umgebung starten:

```bash
docker compose up -d
```

WordPress mountet im Compose-Setup `ddm-api.php`, `ddm-api.css` und `wordpress/mu-plugins/assets/` — nach Logo- oder Plugin-Änderungen Container ggf. neu starten: `docker compose up -d wordpress`.

| Dienst | URL | Beschreibung |
|--------|-----|--------------|
| DDM App | [http://localhost:8080/admin/](http://localhost:8080/admin/) | Admin-Backend (Login) |
| WordPress | [http://localhost:8081](http://localhost:8081) | CMS mit DDM-Shortcodes |
| phpMyAdmin (mysql-ddm) | [http://localhost:8082](http://localhost:8082) | DB-Admin für `mysql-ddm` |
| MySQL | `127.0.0.1:3306` | Datenbank |
| MySQL (DDM) | `127.0.0.1:3307` | Separate DDM-Datenbank |
| Portainer | [http://localhost:9000](http://localhost:9000) | Container-Verwaltung |

**Datenbank-Zugang (Standard, Service `mysql`):**

| Setting | Wert |
|---------|------|
| Host | `127.0.0.1:3306` (lokal) / `mysql:3306` (im Docker-Netz) |
| Datenbank | `usr_web30_1` |
| Benutzer | `mysql_user` |
| Passwort | `mysql_password` |

Zusätzlich existiert der Service **`mysql-ddm`** (Port `3307`, DB `ddm`, User `ddm`) mit phpMyAdmin auf Port **8082**.

Bestehendes Schema importieren, danach Migrationen aus `app/sql/` anwenden (siehe unten).

**Composer-Abhängigkeiten** (dompdf für PDF) werden beim Docker-Build installiert. Lokal:

```bash
cd app && composer install
```

---

## Quick Start (lokal ohne Docker)

### 1. Konfiguration

```bash
cp config.example.php config.php
```

`config.php` liegt **neben** `app/`, nicht im Webroot.

### 2. Datenbank

MySQL starten und Schema importieren. Migrationen in `app/sql/` ausführen.

### 3. Abhängigkeiten & App starten

```bash
cd app
composer install
php -S localhost:8080
```

> **Hinweis:** Der eingebaute PHP-Server (`php -S`) wertet `.htaccess` **nicht** aus. Für lokale Entwicklung reicht das meist; für produktionsnahe Tests Apache (Docker) oder nginx + PHP-FPM verwenden.

Mit sichtbaren Fehlermeldungen:

```bash
# app.env in config.php auf 'dev' setzen, oder:
APP_ENV=dev php -S localhost:8080
```

---

## Konfiguration (`config.php`)

```php
return [
    'app' => [
        'env' => 'dev',                        // dev | prod
        'base_url' => 'http://localhost:8080', // für Login-Links (Admin unter /admin/)
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'user' => 'mysql_user',
        'password' => 'mysql_password',
        'database' => 'usr_web30_1',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'transport' => 'log',   // log | mail | smtp
        // ...
    ],
];
```

Im Docker-Setup wird `config.docker.php` als `/var/www/config.php` gemountet.

---

## Admin-Backend

**URL:** [http://localhost:8080/admin/](http://localhost:8080/admin/)  
Root `/` leitet zum Login weiter.

| Seite | Pfad |
|-------|------|
| Login | `/admin/login.php` |
| Dashboard | `/admin/index.php` |
| Gesamtwertung | `/admin/gesamtwertung.php?jahr={jahr}` |
| Ewige Wertung | `/admin/ewige_wertung.php` |
| Rennergebnisse | `/admin/rennzeiten_list.php?jahr={jahr}&rennen={id}` |
| Fahrer | `/admin/personal_list.php` |
| Vereine | `/admin/vereine_list.php` |
| Rennorte | `/admin/rennorte_list.php` |
| Rennen | `/admin/rennen_list.php` |
| Ergebnisse erfassen | `/admin/rennzeiten_edit.php?rennen={id}` |
| Saisons abschließen | `/admin/saison_admin.php` |
| Admin-Benutzer | `/admin/users_list.php` |

**Erstlogin:** Benutzer `admin`, Passwort `changeme` — Passwortwechsel ist Pflicht.

Weitere Funktionen:

- Admin-Benutzer anlegen, bearbeiten, deaktivieren (Initiales Passwort, Pflicht-Wechsel beim ersten Login)
- Abgeschlossene Rennen (`Beendet = 1`) sind schreibgeschützt; „Rennen wieder öffnen“ im Admin möglich
- Neues Rennen anlegen → Rücksprung zur Rennen-Liste
- Ergebniserfassung Fahrer für Fahrer (Formular leert sich nach Speichern; bestehende Ergebnisse bleiben in der Tabelle)
- **Rennteams (Vereine):** aktiv/inaktiv; nur aktive Teams bei der Fahrer-Zuordnung wählbar
- **Eindeutigkeit:** Vereinsname unique; Kombination Vorname + Nachname + Verein unique pro Fahrer
- **Branding:** DDM-Logo im Admin-Header und auf der Login-Seite

Schema: `app/sql/schema_admin_users.sql` (+ Migration `schema_admin_users_v2.sql` für E-Mail/Token)

Jahr und Rennen in den Wertungsseiten sind per Dropdown wählbar (Standard: aktuelles Jahr).

**Mobile:** Breite Tabellen scrollen horizontal; auf schmalen Displays werden weniger wichtige Spalten ausgeblendet; Platz- und Fahrer-Spalten bleiben beim Scrollen fixiert.

---

## JSON-API (`/api/v1/`)

Read-only JSON-Endpunkte für WordPress, externe Clients oder Debugging:

| Endpunkt | Parameter | Beschreibung |
|----------|-----------|--------------|
| `gesamtwertung.php` | `jahr` | Saisonwertung inkl. `jahre`, `orte`, `standings` |
| `ewige_wertung.php` | `q` (optional) | Ewige Wertung; optional nach Fahrer/Team filtern |
| `ewige_wertung_pdf.php` | `q` (optional) | PDF-Export der Ewigen Wertung |
| `rennergebnisse.php` | `jahr`, `rennen` | Ergebnisse eines abgeschlossenen Rennens |
| `renntermine.php` | `jahr` (optional, Standard: aktuelles Jahr) | Rennkalender mit Status |

Beispiel:

```
GET /api/v1/gesamtwertung.php?jahr=2025
GET /api/v1/rennergebnisse.php?jahr=2025&rennen=42
```

Datenlogik liegt in `app/includes/*_data.php`.

---

## WordPress-Integration

MU-Plugin: `wordpress/mu-plugins/ddm-api.php`  
Styles: `wordpress/mu-plugins/ddm-api.css`  
Logo: `wordpress/mu-plugins/assets/ddm-logo.png` (wird in der Karten-Kopfzeile eingebunden)

Im Docker-Compose wird WordPress mit diesen Umgebungsvariablen konfiguriert:

- `DDM_API_URL=http://ddm/api/v1` — serverseitiger API-Aufruf (Container-zu-Container)
- `DDM_API_PUBLIC_URL=http://localhost:8080/api/v1` — öffentliche URL für Browser-Links (z. B. PDF-Download)

**Produktion (Lehndorf Dumper Club):** `https://www.lehndorf-dumperclub.de/ddm-tool/api/v1/` — siehe `wordpress/wp-config-ddm.example.php`.

**Shortcodes:**

| Shortcode | Beschreibung |
|-----------|--------------|
| `[ddm_gesamtwertung]` | Saisonwertung mit Jahr-Dropdown |
| `[ddm_ewige_wertung]` | Ewige Wertung mit Suche, sortierbaren Spalten und PDF-Download |
| `[ddm_rennergebnisse]` | Rennergebnisse mit Jahr- und Rennen-Dropdown |
| `[ddm_renntermine]` | Renntermine der laufenden Saison (aktuelles Jahr, automatisch) |

Optionale Shortcode-Attribute: `jahr=""`, `rennen=""` (nur Gesamtwertung / Rennergebnisse)  
Interaktive Filter setzen URL-Parameter: `ddm_ew_q`, `ddm_gw_jahr`, `ddm_rg_jahr`, `ddm_rg_rennen`.

Tabellen: horizontales und vertikales Scrollen; Platz- und Fahrer-Spalten bleiben fixiert.

---

### WordPress beim Hoster einbinden

WordPress ruft die DDM-Daten **serverseitig** ab (`wp_remote_get`). Der Browser spricht die API nicht direkt an — wichtig für Shared Hosting und CORS.

#### Übersicht

```
WordPress (z. B. www.lehndorf-dumperclub.de)
    └── Shortcodes → wp_remote_get → DDM-API (öffentlich erreichbar)
                                          └── https://www.lehndorf-dumperclub.de/ddm-tool/api/v1/…
```

DDM-App und WordPress können auf **demselben Server** oder **getrennt** (Subdomain, anderer Hoster) laufen. Voraussetzung: WordPress-Server muss die API-URL per HTTP(S) erreichen können.

#### Deployment-Skript

Für Updates auf dem Server steht `scripts/deploy.sh` bereit. Das **Document Root** wird per Parameter übergeben:

```bash
# Nur DDM-App
./scripts/deploy.sh --docroot /home/user/ddm/app

# DDM-App + WordPress MU-Plugin
./scripts/deploy.sh \
  -d /home/user/ddm/app \
  -w /home/user/wordpress/wp-content/mu-plugins

# Vorschau ohne Änderungen
./scripts/deploy.sh -d /pfad/zum/webroot --dry-run

# Ohne Composer auf dem Zielserver: vendor/ mitkopieren
./scripts/deploy.sh -d /pfad/zum/webroot --with-vendor
```

Das Skript:

- kopiert `app/` per **`cp -a`** ins Ziel-Webroot (bestehende Dateien werden überschrieben)
- führt **`composer install --no-dev`** im Ziel aus (falls Composer vorhanden)
- deployt optional WordPress-Dateien (`ddm-api.php`, `ddm-api.css`, `assets/ddm-logo.png`)
- **überschreibt `config.php` nicht** — die Datei liegt eine Ebene über dem Webroot

#### Schritt 1 — DDM-App beim Hoster deployen

1. Projekt deployen — per Skript (empfohlen) oder manuell per FTP/Git.
2. **Document Root** auf den Ordner `app/` zeigen lassen (nicht auf das gesamte Repository).
3. `config.php` **eine Ebene über** `app/` ablegen (liegt im Repo neben `app/`, nicht im Webroot):

   ```
   /home/user/ddm/
   ├── config.php          ← DB-Zugang, app.base_url, Mail
   └── app/                ← Document Root (öffentlich)
       ├── index.php
       ├── api/v1/
       └── admin/
   ```

4. `config.example.php` nach `config.php` kopieren und anpassen:
   - `db.*` — MySQL-Zugangsdaten des Hosters
   - `app.env` — `'prod'` für Produktion
   - `app.base_url` — öffentliche URL der DDM-App (z. B. `https://rennen.deine-domain.de`)

5. **`composer install --no-dev`** im Webroot ausführen (oder `./scripts/deploy.sh --with-vendor` nutzen).

6. Datenbank importieren und Migrationen aus `app/sql/` ausführen.

7. **Web-Zugriff absichern** — Apache: `app/.htaccess` ist im Repo enthalten; nginx: `docker/nginx/ddm-app.conf.example` anpassen (siehe Abschnitt **Web-Zugriff**).

8. **Test im Browser** — diese URLs müssen JSON liefern:

   ```
   https://rennen.deine-domain.de/api/v1/gesamtwertung.php?jahr=2025
   https://rennen.deine-domain.de/api/v1/ewige_wertung.php
   ```

   Die API ist read-only und absichtlich ohne Login erreichbar (nur Lesezugriff auf Wertungsdaten).

#### Schritt 2 — MU-Plugin in WordPress kopieren

Per Deploy-Skript (`--wordpress`) oder manuell per FTP/SFTP:

```
wp-content/mu-plugins/ddm-api.php
wp-content/mu-plugins/ddm-api.css
wp-content/mu-plugins/assets/ddm-logo.png
```

Quelle im Repository: `wordpress/mu-plugins/` (Ordner `assets/` mit Logo mitkopieren)

MU-Plugins werden automatisch geladen — **keine Aktivierung** im WordPress-Backend nötig. Der Ordner `mu-plugins` ggf. anlegen (`must-use plugins`).

#### Schritt 3 — API-URL für WordPress konfigurieren

Das Plugin liest die Basis-URL der API aus der Konstante `DDM_API_URL` in `wp-config.php` (empfohlen) oder der Umgebungsvariable gleichen Namens (ohne trailing slash, mit `/api/v1` am Ende).

**Variante A — `wp-config.php` (empfohlen, funktioniert fast überall)**

Vor der Zeile `/* That's all, stop editing! */` einfügen:

```php
define('DDM_API_URL', 'https://www.lehndorf-dumperclub.de/ddm-tool/api/v1');
define('DDM_API_PUBLIC_URL', 'https://www.lehndorf-dumperclub.de/ddm-tool/api/v1');
```

`DDM_API_PUBLIC_URL` ist die URL, die der **Browser** für Links (z. B. PDF) aufruft — meist identisch mit `DDM_API_URL`, bei Docker getrennt (siehe `docker-compose.yml`).

Vorlage im Repo: `wordpress/wp-config-ddm.example.php`

**Variante A2 — Config-Datei (wenn wp-config nicht greift, z. B. Multisite)**

Ordner anlegen und Datei kopieren:

```
wp-content/mu-plugins/ddm-config/config.php
```

Inhalt (eine Zeile reicht):

```php
<?php
return 'https://www.lehndorf-dumperclub.de/ddm-tool/api/v1';
```

Vorlage: `wordpress/mu-plugins/ddm-config/config.example.php` — dieser Ordner wird von WordPress **nicht** als Plugin geladen.

**Variante B — `putenv` in `wp-config.php`**

```php
putenv('DDM_API_URL=https://www.lehndorf-dumperclub.de/ddm-tool/api/v1');
```

**Variante C — Apache `.htaccess` im WordPress-Webroot**

```apache
SetEnv DDM_API_URL https://www.lehndorf-dumperclub.de/ddm-tool/api/v1
```

**Variante D — Umgebungsvariable beim Hoster**

Manche Panel (Plesk, cPanel, Managed WordPress) erlauben Custom Environment Variables — dort `DDM_API_URL` setzen.

> **Hinweis:** Der Fallback `http://ddm/api/v1` gilt nur für Docker. Beim Hoster **muss** `DDM_API_URL` gesetzt werden, sonst schlagen die Shortcodes fehl.

#### Schritt 4 — Shortcodes auf Seiten einfügen

Im Block-Editor (Shortcode-Block) oder Classic Editor:

```
[ddm_gesamtwertung]
[ddm_ewige_wertung]
[ddm_rennergebnisse]
[ddm_renntermine]
```

Seite veröffentlichen und im Frontend prüfen.

#### Schritt 5 — Funktionstest & Fehlersuche

| Problem | Lösung |
|---------|--------|
| „Ungültige API-Antwort“ / Timeout | API-URL im Browser testen; `DDM_API_URL` prüfen; HTTPS/HTTP konsistent |
| Leere Tabelle | Noch keine abgeschlossenen Rennen / keine Daten für gewähltes Jahr |
| Styling fehlt | `ddm-api.css` im Ordner `mu-plugins` vorhanden? |
| Logo fehlt | `wp-content/mu-plugins/assets/ddm-logo.png` vorhanden? Container/Deploy: assets-Ordner mitkopieren |
| PDF-Download leer / falsch | `DDM_API_PUBLIC_URL` setzen (Browser-URL der API, nicht die interne Docker-URL) |
| Admin erreichbar, API nicht | Document Root muss `app/` sein; Pfad `/api/v1/` prüfen |
| 403 auf `/ddm-tool/` oder `/admin/` | `.htaccess` aktualisieren (URI-Regeln für Unterverzeichnis); `index.php` vorhanden? |
| WordPress kann API nicht erreichen | Bei manchen Hostern blockiert `allow_url_fopen` / ausgehende HTTP — Support fragen oder API auf demselben Server betreiben |

Die Fehlermeldung im Frontend zeigt bei API-Problemen die aufgerufene URL an (klein unter der Meldung).

#### Typische Deployment-Varianten

| Variante | DDM-App | WordPress | `DDM_API_URL` |
|----------|---------|-----------|---------------|
| **Lehndorf (Prod)** | `www.lehndorf-dumperclub.de/ddm-tool/` → `app/` | gleiche Domain | `https://www.lehndorf-dumperclub.de/ddm-tool/api/v1` |
| Subdomain | `rennen.domain.de` → `app/` | `www.domain.de` | `https://rennen.domain.de/api/v1` |
| Unterverzeichnis | `domain.de/rennen/` → `app/` | `domain.de` | `https://domain.de/rennen/api/v1` |
| Gleicher Server, zwei vHosts | eigenes vHost | eigenes vHost | öffentliche URL der DDM-App |
| Docker lokal | `:8080` | `:8081` | `http://ddm/api/v1` (intern) + `DDM_API_PUBLIC_URL=http://localhost:8080/api/v1` |

#### Sicherheit

- `config.php` nie ins Webroot legen (nur neben `app/`).
- Admin-Bereich `/admin/` ist passwortgeschützt; die JSON-API liefert nur öffentliche Wertungsdaten (read-only).
- Webroot absichern: nur `index.php`, `/admin/` und `/api/` erreichbar (siehe Abschnitt **Web-Zugriff**).
- Für Produktion HTTPS auf beiden Seiten (WordPress + DDM) verwenden.

---

## Web-Zugriff absichern

Im Webroot (`app/`) sollen nur diese Pfade erreichbar sein:

| Erlaubt | Gesperrt |
|---------|----------|
| `/index.php` | `/database.php` |
| `/admin/` | `/sql/`, `/var/` |
| `/api/` | `/includes/*.php` |
| `/includes/theme.css` (Stylesheet) | alle übrigen PHP-Dateien im Root |

### Apache (`.htaccess`)

Liegt in `app/.htaccess`; zusätzliche Absicherung in `app/sql/`, `app/includes/` und `app/var/`.

Voraussetzung: `AllowOverride All` und `mod_rewrite` (im Docker-Image `ddm` bereits gesetzt).

**Unterverzeichnis (z. B. `/ddm-tool/`):** Die `.htaccess` erkennt `/admin/`, `/api/` und `index.php` in der URL automatisch. Bei Problemen optional in `app/.htaccess` setzen: `RewriteBase /ddm-tool/`

Nach Änderungen am Dockerfile:

```bash
docker compose build ddm && docker compose up -d ddm
```

### nginx + PHP-FPM

`.htaccess` wird von nginx **ignoriert**. Stattdessen die Server-Konfiguration anpassen.

Beispiel: `docker/nginx/ddm-app.conf.example` — gleiche Regeln wie oben, inkl. `fastcgi_pass` zu PHP-FPM.

Kurzüberblick:

```nginx
root /pfad/zu/app;

location ^~ /sql/   { return 403; }
location ^~ /var/   { return 403; }
location = /database.php { return 403; }

location ^~ /includes/ {
    location ~ \.php$ { return 403; }
    try_files $uri =404;
}

location = /index.php { … fastcgi … }
location ^~ /admin/   { … fastcgi … }
location ^~ /api/     { … fastcgi … }

location ~ \.php$ { return 403; }  # alles übrige PHP blockieren
```

`fastcgi_pass` und `root` an die Umgebung anpassen (Socket, Port, Unterverzeichnis).

---

## Wertungsregeln

Zeiten werden als **MM:SS:MI** (Minuten : Sekunden : Hundertstelsekunden) gespeichert, intern als 6-stellige Ganzzahl.

| Regel | Detail |
|-------|--------|
| **Endzeit (GZeit)** | Rennzeit + 1 Sekunde pro Reifen |
| **Platzierung** | Sortierung nach GZeit aufsteigend; bei Gleichstand gleicher Platz, nächster Platz entfällt |
| **Punkte** | 20, 18, 16, 14, 12, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1 für Plätze 1–15 |
| **DNF** | Standardzeit `99:99:99`, rangiert hinten |
| **Gesamtwertung** | Nur Rennen mit `rennen.Beendet = 1`; fehlende Rennen = Platz 777 (Tie-Breaker) |
| **Ewige Titel** | 🏆 / 🥈 / 🥉 nur für abgeschlossene Saisons |

Kernlogik:

- Rennergebnisse: `app/includes/rennzeiten_scoring.php`
- Gesamtwertung: `app/includes/gesamtwertung_scoring.php`

---

## Ergebnis-Workflow

```mermaid
flowchart TD
    A[Rennen öffnen] --> B{Abgeschlossen?}
    B -->|Nein| C[Ergebnisse erfassen / bearbeiten]
    B -->|Ja| D[Nur Ansicht]
    C --> E[Zeiten parsen, GZeit berechnen]
    E --> F[Platzierung + Punkte]
    F --> G[Speichern in rennzeiten]
    G --> H[Rennen abschließen optional]
    H --> D
```

Beim Speichern:

1. CSRF-Prüfung, keine doppelten Fahrer pro Rennen
2. **GZeit** = Zeit + (Reifen × 1 s), bei DNF Standardzeit
3. Sortieren, **Pos** und **Punkte** vergeben (geteilte Plätze bei gleicher GZeit)
4. Team-Snapshot über `rennzeiten.VereinID` (`schema_rennzeiten_verein.sql`)
5. Neue Ergebnisse werden mit bestehenden zusammengeführt (Fahrer für Fahrer erfassen)

---

## SQL-Migrationen (`app/sql/`)

| Datei | Inhalt |
|-------|--------|
| `schema_rennen_beendet.sql` | Spalte `rennen.Beendet` |
| `schema_saisons.sql` | Saison-Abschluss |
| `schema_rennzeiten_verein.sql` | Team-Snapshot in Ergebnissen |
| `schema_rennzeiten_drop_punkte2.sql` | Legacy-Spalte `rennzeiten.Punkte2` entfernen |
| `schema_admin_users.sql` | Admin-Benutzer (Initial: admin/changeme) |
| `schema_admin_users_v2.sql` | E-Mail, Login-Token, Pflicht-Passwortwechsel |
| `schema_personal_unique_fahrer_team.sql` | Unique: Vorname + Nachname + Verein (`personal`) |
| `schema_vereine_unique_name.sql` | Unique: Vereinsname |
| `schema_vereine_aktiv.sql` | Spalte `vereine.Aktiv` (Rennteam aktiv/inaktiv) |

Alle Migrationen der Reihe nach ausführen; bei Unique-Indizes vorher Duplikate bereinigen.

---

## Projektstruktur (Details)

```
app/
├── .htaccess                  # Zugriffsschutz (Apache)
├── assets/
│   └── ddm-logo.png           # Logo (Admin, PDF)
├── composer.json              # dompdf für PDF-Export
├── index.php                  # Weiterleitung → admin/login.php
├── database.php               # DB-Verbindung (via .htaccess gesperrt)
├── admin/                     # Backend (Auth erforderlich)
│   ├── index.php
│   ├── gesamtwertung.php
│   ├── ewige_wertung.php
│   ├── rennzeiten_list.php
│   └── …
├── api/v1/                    # JSON-API (öffentlich)
│   ├── ewige_wertung_pdf.php
│   └── …
├── includes/
│   ├── .htaccess              # blockiert direkten Zugriff auf *.php
│   ├── bootstrap.php
│   ├── app_config.php         # config.php laden
│   ├── auth.php               # Admin-Session
│   ├── branding.php           # Logo-Hilfsfunktionen
│   ├── mail.php               # E-Mail / Log-Transport
│   ├── theme.css              # UI-Theme (öffentlich lesbar)
│   ├── ewige_wertung_pdf.php
│   ├── vereine_helper.php     # aktive Rennteams für Fahrer-Formular
│   ├── nav-admin.php
│   ├── rennzeiten_scoring.php
│   ├── gesamtwertung_scoring.php
│   ├── gesamtwertung_data.php
│   ├── ewige_wertung_data.php
│   ├── rennergebnisse_data.php
│   └── renntermine_data.php
├── sql/                       # Migrationen (.htaccess: kein Web-Zugriff)
└── var/                       # Mail-Log (transport: log)
```

---

## Lizenz

Privates / internes DDM-Tooling.
