<?php
$pageTitle = 'DDM Admin';
require_once __DIR__ . '/../includes/admin_init.php';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<div class="row g-4">

    <div class="col-md-6">
        <div class="card card-section-wertung p-3 shadow-sm h-100">
            <h4>🏆 Wertungen & Ergebnisse</h4>

            <a href="gesamtwertung.php" class="btn btn-primary w-100 mb-2">
                📊 Gesamtwertung (Saison)
            </a>

            <a href="ewige_wertung.php" class="btn btn-outline-primary w-100 mb-2">
                🌍 Ewige Wertung
            </a>

            <a href="rennzeiten_list.php" class="btn btn-primary w-100">
                🏎️ Rennergebnisse
            </a>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-section-verwaltung p-3 shadow-sm h-100">
            <h4>⚙ Stammdaten</h4>

            <a href="personal_list.php" class="btn btn-outline-secondary w-100 mb-2">
                👤 Fahrer (Personal)
            </a>

            <a href="vereine_list.php" class="btn btn-outline-secondary w-100 mb-2">
                🏁 Vereine
            </a>

            <a href="rennorte_list.php" class="btn btn-outline-secondary w-100 mb-2">
                📍 Rennorte
            </a>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-section-verwaltung p-3 shadow-sm h-100">
            <h4>🏎 Rennen & Saisons</h4>

            <a href="rennen_list.php" class="btn btn-outline-secondary w-100 mb-2">
                🏁 Rennen
            </a>

            <a href="saison_admin.php" class="btn btn-outline-warning w-100">
                🏆 Saisons abschließen
            </a>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-section-verwaltung p-3 shadow-sm h-100">
            <h4>🔐 System</h4>

            <a href="users_list.php" class="btn btn-outline-secondary w-100 mb-2">
                👥 Admin-Benutzer
            </a>

            <a href="change_password.php" class="btn btn-outline-secondary w-100">
                🔑 Passwort ändern
            </a>
        </div>
    </div>

    <div class="col-12">
        <div class="card p-3 shadow-sm">
            <h5>🌐 JSON-API (öffentlich)</h5>
            <p class="text-muted mb-2">Read-only Endpunkte für WordPress und externe Einbindung — ohne Login erreichbar.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="../api/v1/renntermine.php" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">API: Renntermine</a>
                <a href="../api/v1/gesamtwertung.php?jahr=<?= (int)date('Y') ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">API: Gesamtwertung</a>
                <a href="../api/v1/ewige_wertung.php" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">API: Ewige Wertung</a>
                <a href="../api/v1/rennergebnisse.php" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">API: Rennergebnisse</a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
