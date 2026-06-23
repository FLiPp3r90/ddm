# DDM Rennverwaltung

Web-based race management for the DDM series: manage drivers, teams, venues, and race weekends, enter results, and view season and all-time standings.

Built with plain PHP and MySQL — no framework, easy to host on any LAMP stack.

---

## Features

| Area | What you can do |
|------|-----------------|
| **Master data** | Manage drivers (`personal`), clubs (`vereine`), and venues (`rennorte`) |
| **Races** | Create and edit race events with date, time, and venue |
| **Results** | Enter lap times, tire penalties, and DNF status per driver |
| **Standings** | Season table (`gesamtwertung`) and all-time ranking (`ewige_wertung`) |
| **Seasons** | Close a season so championship titles count in the eternal ranking |
| **Race status** | Mark a race as finished — only finished races count toward the season table |

---

## Tech stack

- **PHP 8+** (built-in dev server or Apache/nginx)
- **MySQL 8**
- **Bootstrap 5** + shared theme (`app/includes/theme.css`)
- **Docker Compose** for local MySQL (optional Portainer)

---

## Quick start

### 1. Start the database

```bash
docker compose up -d mysql
```

This creates:

| Setting | Value |
|---------|-------|
| Host | `127.0.0.1:3306` |
| Database | `usr_web30_1` |
| User | `mysql_user` |
| Password | `mysql_password` |

Import your existing schema/data into MySQL, then apply migrations in `app/sql/` if needed:

- `schema_rennen_beendet.sql` — `rennen.Beendet` flag for finished races
- `schema_saisons.sql` — season close/open tracking

### 2. Start the app

```bash
cd app
php -S localhost:8080
```

Open [http://localhost:8080](http://localhost:8080) for the dashboard.

For development with visible errors:

```bash
APP_ENV=dev php -S localhost:8080
```

### 3. Run tests

```bash
cd app
php testrun.php
```

Runs scoring logic tests (time parsing, ranking, DNF, points) without a database.

---

## Project layout

```
ddm/
├── app/
│   ├── index.php              # Dashboard
│   ├── database.php           # DB connection
│   ├── gesamtwertung.php      # Season standings
│   ├── ewige_wertung.php      # All-time standings
│   ├── rennzeiten_edit.php    # Enter / edit race results
│   ├── rennzeiten_list.php    # Browse finished race results
│   ├── rennen_edit.php        # Create / edit races (+ embedded results)
│   ├── saison_admin.php       # Close / reopen seasons
│   ├── includes/
│   │   ├── head.php           # Shared HTML head
│   │   ├── nav.php            # Site header
│   │   ├── theme.css          # Red/blue UI theme
│   │   └── rennzeiten_scoring.php  # Time format, ranking, points
│   ├── sql/                   # Schema patches
│   ├── tests/                 # Test suites
│   └── testrun.php            # CLI test runner
├── docker-compose.yml
└── README.md
```

---

## Scoring rules

Times are stored as **MM:SS:II** (minutes : seconds : hundredths), internally as a 6-digit integer.

| Rule | Detail |
|------|--------|
| **Adjusted time (GZeit)** | Race time + 1 second per tire used |
| **Ranking** | Sort by GZeit ascending; ties broken by driver ID |
| **Points** | 20, 18, 16, 14, 12, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1 for places 1–15 |
| **DNF** | Checkbox sets a default time (`99:99:99`); driver ranks last |
| **Season table** | Only races with `rennen.Beendet = 1` count |
| **Eternal titles** | 🏆 / 🥈 / 🥉 only for seasons marked closed in `saison_admin.php` |

Core logic lives in `app/includes/rennzeiten_scoring.php` and is covered by `php testrun.php`.

---

## Results workflow

```mermaid
flowchart TD
    A[Open race results] --> B{Action?}
    B -->|GET| C[Load race, drivers, saved results]
    B -->|Save| D[Parse times and DNF flags]
    B -->|Delete| E[Remove one driver result]
    D --> F[Calculate GZeit with tire penalty]
    F --> G[Rank and assign points]
    G --> H[Upsert into rennzeiten]
    C --> I[Display sorted results]
    H --> I
    E --> I
```

When saving:

1. Validate CSRF token and driver rows (no duplicates, valid times).
2. Compute **GZeit** = time + (tires × 1 s), or DNF default time.
3. Sort all finishers and assign **Pos** + **Punkte**.
4. Write to `rennzeiten` (insert or update per driver/race).

---

## Configuration

Database credentials are in `app/database.php`:

```php
$mysqli = new mysqli(
    '127.0.0.1',
    'mysql_user',
    'mysql_password',
    'usr_web30_1'
);
```

Adjust host, user, password, and database name for your environment.

---

## Main pages

| Page | URL |
|------|-----|
| Dashboard | `/index.php` |
| Season standings | `/gesamtwertung.php` |
| All-time ranking | `/ewige_wertung.php` |
| Race results (view) | `/rennzeiten_list.php` |
| Enter results | `/rennzeiten_edit.php?rennen={id}` |
| Manage races | `/rennen_list.php` |
| Close seasons | `/saison_admin.php` |

---

## License

Private / internal DDM tooling.
