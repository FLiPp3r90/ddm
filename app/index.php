<?php
$pageTitle = 'DDM Rennverwaltung';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav-public.php'; ?>

<div class="row g-4 justify-content-center">

    <div class="col-lg-8">
        <div class="card card-section-wertung p-4 shadow-sm">
            <h2 class="mb-3">🏆 Wertungen & Ergebnisse</h2>
            <p class="text-muted mb-4">Aktuelle Saisonstände und Rennergebnisse der DDM Rennverwaltung.</p>

            <a href="gesamtwertung.php" class="btn btn-primary btn-lg w-100 mb-2">
                📊 Gesamtwertung (Saison)
            </a>

            <a href="ewige_wertung.php" class="btn btn-outline-primary btn-lg w-100 mb-2">
                🌍 Ewige Wertung
            </a>

            <a href="rennzeiten_list.php" class="btn btn-primary btn-lg w-100">
                🏎️ Rennergebnisse
            </a>
        </div>
    </div>

</div>

</body>
</html>
