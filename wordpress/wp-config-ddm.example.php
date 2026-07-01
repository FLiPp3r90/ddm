<?php
/**
 * DDM API — Zeilen in wp-config.php einfügen.
 *
 * WICHTIG: Vor „That's all, stop editing!“ und VOR require wp-settings.php!
 * Nicht ans Ende der Datei hinter wp-settings.php setzen — dann greift es nicht zuverlässig.
 */

define('DDM_API_URL', 'https://www.lehndorf-dumperclub.de/ddm-tool/api/v1');

// Optional: für ältere Plugin-Versionen (< 0.3.5), die nur getenv() nutzen
putenv('DDM_API_URL=' . DDM_API_URL);
