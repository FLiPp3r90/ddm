<?php
$pageTitle = 'DDM Verwaltung';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav.php'; ?>

<div class="row g-4">

    <!-- WERTUNGEN -->
    <div class="col-md-6">
        <div class="card card-section-wertung p-3 shadow-sm h-100">
            <h4>🏆 Wertungen</h4>

            <a href="gesamtwertung.php" class="btn btn-primary btn-lg w-100 mb-2">
                📊 Gesamtwertung (Saison)
            </a>

            <a href="ewige_wertung.php" class="btn btn-outline-primary btn-lg w-100">
                🌍 Ewige Wertung
            </a>

            <a href="rennzeiten_list.php" class="btn btn-primary btn-lg w-100 mt-2">
                🏎️ Rennergebnisse
            </a>
        </div>
    </div>

    <!-- VERWALTUNG -->
    <div class="col-md-6">
        <div class="card card-section-verwaltung p-3 shadow-sm h-100">
            <h4>⚙ Verwaltung</h4>

            <a href="personal_list.php" class="btn btn-outline-secondary w-100 mb-2">
                👤 Fahrer (Personal)
            </a>

            <a href="vereine_list.php" class="btn btn-outline-secondary w-100 mb-2">
                🏁 Vereine
            </a>

            <a href="rennorte_list.php" class="btn btn-outline-secondary w-100 mb-2">
                📍 Rennorte
            </a>

            <a href="rennen_list.php" class="btn btn-outline-secondary w-100 mb-2">
                🏁 Rennen
            </a>

            <a href="saison_admin.php" class="btn btn-outline-warning w-100">
                🏆 Saisons abschließen
            </a>
        </div>
    </div>

    <!-- QUICK INFO -->
    <div class="col-12">
        <div class="card p-3 shadow-sm">
            <h5>ℹ System Status</h5>
            <div class="row g-3">

                <div class="col-md-3">
                    <div class="ddm-status-blue">
                        Datenbank aktiv
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="ddm-status-blue">
                        Auswertung bereit
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="ddm-status-red">
                        Rennsystem aktiv
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="ddm-status-blue">
                        DDM Tool v1
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

</body>
</html>
