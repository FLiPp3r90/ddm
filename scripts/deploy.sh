#!/usr/bin/env bash
#
# DDM Deployment — kopiert app/ ins Ziel-Webroot und optional das WordPress MU-Plugin.
#
# Usage:
#   ./scripts/deploy.sh --docroot /pfad/zum/webroot
#   ./scripts/deploy.sh -d /home/user/ddm/app --wordpress /home/user/wp/wp-content/mu-plugins
#   ./scripts/deploy.sh -d /var/www/ddm/app --dry-run
#
# config.php liegt laut Konvention eine Ebene über dem Webroot und wird nicht überschrieben.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_SRC="${ROOT_DIR}/app"
WP_SRC="${ROOT_DIR}/wordpress/mu-plugins"

DOCROOT=""
WP_TARGET=""
DRY_RUN=0
WITH_VENDOR=0

usage() {
    sed -n '3,10p' "$0" | sed 's/^# \?//'
    echo
    echo "Optionen:"
    echo "  -d, --docroot PATH       Ziel-Document-Root (Pfad zu app/ auf dem Server) — Pflicht"
    echo "  -w, --wordpress PATH     WordPress MU-Plugins-Verzeichnis (optional)"
    echo "      --with-vendor        vendor/ mitkopieren (wenn auf dem Ziel kein Composer läuft)"
    echo "      --dry-run            Nur anzeigen, nichts kopieren"
    echo "  -h, --help               Diese Hilfe"
}

log() {
    printf '==> %s\n' "$*"
}

die() {
    printf 'Fehler: %s\n' "$*" >&2
    exit 1
}

cp_a() {
    local src="$1"
    local dest="$2"

    if [[ "$DRY_RUN" -eq 1 ]]; then
        log "cp -a $src -> $dest"
        return
    fi

    cp -a "$src" "$dest"
}

should_skip_app_entry() {
    local name="$1"

    case "$name" in
        .git|var)
            return 0
            ;;
        vendor)
            [[ "$WITH_VENDOR" -eq 0 ]]
            return
            ;;
    esac

    return 1
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        -d|--docroot)
            [[ $# -ge 2 ]] || die "Option $1 erwartet einen Pfad."
            DOCROOT="$2"
            shift 2
            ;;
        -w|--wordpress)
            [[ $# -ge 2 ]] || die "Option $1 erwartet einen Pfad."
            WP_TARGET="$2"
            shift 2
            ;;
        --with-vendor)
            WITH_VENDOR=1
            shift
            ;;
        --dry-run)
            DRY_RUN=1
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            die "Unbekannte Option: $1 ( --help für Hilfe)"
            ;;
    esac
done

[[ -n "$DOCROOT" ]] || die "Bitte --docroot angeben."

[[ -d "$APP_SRC" ]] || die "App-Quellordner fehlt: $APP_SRC"

mkdir -p "$DOCROOT"
DOCROOT="$(cd "$DOCROOT" && pwd)"

if [[ -n "$WP_TARGET" ]]; then
    mkdir -p "$WP_TARGET"
    WP_TARGET="$(cd "$WP_TARGET" && pwd)"
fi

deploy_app() {
    log "Deploy App: $APP_SRC/ -> $DOCROOT/"

    shopt -s dotglob nullglob
    for entry in "$APP_SRC"/*; do
        name="$(basename "$entry")"
        if should_skip_app_entry "$name"; then
            continue
        fi
        cp_a "$entry" "$DOCROOT/"
    done
    shopt -u dotglob nullglob

    if [[ "$WITH_VENDOR" -eq 1 ]]; then
        log "vendor/ wurde mitkopiert (--with-vendor)."
        return
    fi

    if [[ "$DRY_RUN" -eq 1 ]]; then
        log "Dry-run: composer install übersprungen."
        return
    fi

    if command -v composer >/dev/null 2>&1; then
        log "Composer install (production) in $DOCROOT"
        composer install --no-dev --no-interaction --optimize-autoloader --working-dir="$DOCROOT"
    elif [[ -d "${APP_SRC}/vendor" ]]; then
        log "Composer nicht gefunden — vendor/ aus Quellprojekt kopieren."
        cp_a "${APP_SRC}/vendor" "$DOCROOT/"
    else
        die "Kein Composer und kein vendor/ im Quellprojekt. Bitte lokal „composer install“ ausführen oder --with-vendor nutzen."
    fi
}

deploy_wordpress() {
    log "Deploy WordPress MU-Plugin: $WP_SRC/ -> $WP_TARGET/"

    cp_a "$WP_SRC/ddm-api.php" "$WP_TARGET/"
    cp_a "$WP_SRC/ddm-api.css" "$WP_TARGET/"

    if [[ "$DRY_RUN" -eq 1 ]]; then
        log "cp -a $WP_SRC/assets/. -> $WP_TARGET/assets/"
        return
    fi

    mkdir -p "${WP_TARGET}/assets"
    cp -a "$WP_SRC/assets/." "$WP_TARGET/assets/"
}

verify_app() {
    [[ "$DRY_RUN" -eq 1 ]] && return

    [[ -f "${DOCROOT}/index.php" ]] || die "Deploy unvollständig: ${DOCROOT}/index.php fehlt."
    [[ -f "${DOCROOT}/.htaccess" ]] || log "Hinweis: ${DOCROOT}/.htaccess fehlt — Apache-Schutz prüfen."

    local config_parent
    config_parent="$(dirname "$DOCROOT")"
    if [[ ! -f "${config_parent}/config.php" ]]; then
        log "Hinweis: ${config_parent}/config.php fehlt noch (aus config.example.php anlegen)."
    fi
}

main() {
    log "DDM Deploy"
    log "Quelle:  $ROOT_DIR"
    log "Webroot: $DOCROOT"
    [[ -n "$WP_TARGET" ]] && log "WordPress MU-Plugins: $WP_TARGET"

    deploy_app

    if [[ -n "$WP_TARGET" ]]; then
        deploy_wordpress
    fi

    verify_app

    if [[ "$DRY_RUN" -eq 1 ]]; then
        log "Dry-run abgeschlossen — keine Dateien geändert."
    else
        log "Deploy abgeschlossen."
    fi
}

main
