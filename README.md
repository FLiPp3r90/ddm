# DDM Rennverwaltung

Webbasierte Rennverwaltung für die DDM-Serie: Fahrer, Vereine und Rennorte pflegen, Rennergebnisse erfassen, Saison- und Gesamtwertungen anzeigen.

Gebaut mit **PHP 8+** und **MySQL 8** — ohne Framework, leicht auf LAMP oder Docker zu betreiben.

---

## Features

| Bereich | Funktion |
|---------|----------|
| **Stammdaten** | Fahrer (`personal`), Vereine (`vereine`), Rennorte (`rennorte`) |
| **Rennen** | Termine anlegen, bearbeiten, als abgeschlossen markieren |
| **Ergebnisse** | Zeiten (MM:SS:MI), Reifenstrafe, DNF; automatische Platzierung und Punkte |
| **Gesamtwertung** | Saisonwertung nach abgeschlossenen Rennen, Jahr wählbar |
| **Ewige Wertung** | Langzeit-Ranking inkl. Meister-/Vize-/Bronze-Titel |
| **Saisons** | Saison abschließen → Titel zählen in der ewigen Wertung |
| **Admin-Backend** | Geschützter Bereich unter `/admin/` mit Login und Benutzerverwaltung |
| **JSON-API** | Read-only Endpunkte unter `/api/v1/` für externe Einbindung |
| **WordPress** | Shortcodes für Tabellen-Ansichten (optional via Docker) |

---

## Tech-Stack

- **PHP 8.2** (Apache im Docker-Container oder eingebauter Dev-Server)
- **MySQL 8**
- **Bootstrap 5** + gemeinsames Theme (`app/includes/theme.css`)
- **WordPress 6.7** (optional, Port 8081) mit MU-Plugin `wordpress/mu-plugins/ddm-api.php`
- **Docker Compose** — MySQL, DDM-App, WordPress, Portainer

---

## Architektur

```
ddm/
├── config.php              # Zentrale Konfiguration (DB, Mail, Umgebung) — NICHT im Webroot
├── config.example.php      # Vorlage für lokale Einrichtung
├── config.docker.php       # Konfiguration für Docker-Compose
├── app/                    # Webroot (öffentlich + API)
│   ├── index.php           # Öffentliche Startseite
│   ├── gesamtwertung.php   # Saisonwertung
│   ├── ewige_wertung.php   # Ewige Wertung
│   ├── rennzeiten_list.php # Rennergebnisse (Jahr/Rennen wählbar)
│   ├── admin/              # Geschütztes Backend
│   ├── api/v1/             # JSON-API
│   ├── includes/           # Shared Logic, Auth, Scoring, Theme
│   └── sql/                # Schema-Migrationen
├── wordpress/mu-plugins/   # WordPress-Shortcodes + CSS
└── docker-compose.yml
```

**Trennung öffentlich / admin**

- Öffentlich: Wertungen und Ergebnisse ohne Login
- Admin: Stammdaten, Ergebniserfassung, Saisonabschluss, Benutzerverwaltung

---

## Quick Start (Docker)

Gesamte Umgebung starten:

```bash
docker compose up -d
```

| Dienst | URL | Beschreibung |
|--------|-----|--------------|
| DDM App | [http://localhost:8080](http://localhost:8080) | PHP-Frontend + API |
| WordPress | [http://localhost:8081](http://localhost:8081) | CMS mit DDM-Shortcodes |
| MySQL | `127.0.0.1:3306` | Datenbank |
| Portainer | [http://localhost:9000](http://localhost:9000) | Container-Verwaltung |

**Datenbank-Zugang (Standard):**

| Setting | Wert |
|---------|------|
| Host | `127.0.0.1:3306` (lokal) / `mysql:3306` (im Docker-Netz) |
| Datenbank | `usr_web30_1` |
| Benutzer | `mysql_user` |
| Passwort | `mysql_password` |

Bestehendes Schema importieren, danach Migrationen aus `app/sql/` anwenden (siehe unten).

---

## Quick Start (lokal ohne Docker)

### 1. Konfiguration

```bash
cp config.example.php config.php
```

`config.php` liegt **neben** `app/`, nicht im Webroot.

### 2. Datenbank

MySQL starten und Schema importieren. Migrationen in `app/sql/` ausführen.

### 3. App starten

```bash
cd app
php -S localhost:8080
```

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
        'base_url' => 'http://localhost:8080', // für Login-Links per E-Mail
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

| Seite | Pfad |
|-------|------|
| Login | `/admin/login.php` |
| Dashboard | `/admin/index.php` |
| Fahrer | `/admin/personal_list.php` |
| Vereine | `/admin/vereine_list.php` |
| Rennorte | `/admin/rennorte_list.php` |
| Rennen | `/admin/rennen_list.php` |
| Ergebnisse erfassen | `/admin/rennzeiten_edit.php?rennen={id}` |
| Saisons abschließen | `/admin/saison_admin.php` |
| Admin-Benutzer | `/admin/users_list.php` |

**Erstlogin:** Benutzer `admin`, Passwort `changeme` — Passwortwechsel ist Pflicht.

Weitere Funktionen:

- Admin-Benutzer anlegen, bearbeiten, deaktivieren
- Login-Link per E-Mail (Token, einmalig gültig)
- Abgeschlossene Rennen (`Beendet = 1`) sind schreibgeschützt; „Rennen wieder öffnen“ im Admin möglich

Schema: `app/sql/schema_admin_users.sql` (+ Migration `schema_admin_users_v2.sql` für E-Mail/Token)

---

## Öffentliche Seiten

| Seite | URL |
|-------|-----|
| Startseite | `/index.php` |
| Gesamtwertung | `/gesamtwertung.php?jahr={jahr}` |
| Ewige Wertung | `/ewige_wertung.php` |
| Rennergebnisse | `/rennzeiten_list.php?jahr={jahr}&rennen={id}` |

Jahr und Rennen sind per Dropdown wählbar (Standard: aktuelles Jahr).

**Mobile:** Breite Tabellen scrollen horizontal; auf schmalen Displays werden weniger wichtige Spalten ausgeblendet; Platz- und Fahrer-Spalten bleiben beim Scrollen fixiert.

---

## JSON-API (`/api/v1/`)

Read-only JSON-Endpunkte für WordPress, externe Clients oder Debugging:

| Endpunkt | Parameter | Beschreibung |
|----------|-----------|--------------|
| `gesamtwertung.php` | `jahr` | Saisonwertung inkl. `jahre`, `orte`, `standings` |
| `ewige_wertung.php` | — | Ewige Wertung |
| `rennergebnisse.php` | `jahr`, `rennen` | Ergebnisse eines abgeschlossenen Rennens |
| `renntermine.php` | `jahr` | Rennkalender mit Status |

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

Im Docker-Compose wird WordPress mit `DDM_API_URL=http://ddm/api/v1` konfiguriert.

**Shortcodes:**

| Shortcode | Beschreibung |
|-----------|--------------|
| `[ddm_gesamtwertung]` | Saisonwertung mit Jahr-Dropdown |
| `[ddm_ewige_wertung]` | Ewige Wertung |
| `[ddm_rennergebnisse]` | Rennergebnisse mit Jahr- und Rennen-Dropdown |
| `[ddm_renntermine jahr="2025"]` | Renntermine eines Jahres |

Optionale Shortcode-Attribute: `jahr=""`, `rennen=""`  
Interaktive Filter setzen URL-Parameter: `ddm_gw_jahr`, `ddm_rg_jahr`, `ddm_rg_rennen`.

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

---

## SQL-Migrationen (`app/sql/`)

| Datei | Inhalt |
|-------|--------|
| `schema_rennen_beendet.sql` | Spalte `rennen.Beendet` |
| `schema_saisons.sql` | Saison-Abschluss |
| `schema_rennzeiten_verein.sql` | Team-Snapshot in Ergebnissen |
| `schema_admin_users.sql` | Admin-Benutzer (Initial: admin/changeme) |
| `schema_admin_users_v2.sql` | E-Mail, Login-Token, Pflicht-Passwortwechsel |

---

## Projektstruktur (Details)

```
app/
├── index.php, gesamtwertung.php, ewige_wertung.php, rennzeiten_list.php
├── database.php                 # DB-Verbindung via config.php
├── admin/                       # Backend (Auth erforderlich)
├── api/v1/                      # JSON-API
├── includes/
│   ├── bootstrap.php
│   ├── app_config.php           # config.php laden
│   ├── auth.php                 # Admin-Session, Login-Token
│   ├── mail.php                 # E-Mail / Log-Transport
│   ├── theme.css                # UI-Theme (Desktop + Mobile)
│   ├── nav-public.php / nav-admin.php
│   ├── rennzeiten_scoring.php
│   ├── gesamtwertung_scoring.php
│   ├── gesamtwertung_data.php
│   ├── ewige_wertung_data.php
│   ├── rennergebnisse_data.php
│   └── renntermine_data.php
├── sql/
└── var/                         # Mail-Log (transport: log)
```

---

## Lizenz

Privates / internes DDM-Tooling.
