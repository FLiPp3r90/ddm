<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>DDM Verwaltung</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
}

.card {
    border-radius: 14px;
    transition: 0.2s;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
}

.btn-lg {
    padding: 14px;
    font-size: 16px;
}

.header {
    background: #111827;
    color: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
}
</style>

</head>

<body class="container mt-4">

<div class="header">
    <h1 class="mb-0">🏁 DDM Rennverwaltung</h1>
    <small>Dashboard für Rennen, Fahrer, Vereine und Auswertung</small>
</div>

<div class="row g-4">

    <!-- WERTUNGEN -->
    <div class="col-md-6">
        <div class="card p-3 shadow-sm h-100">
            <h4>🏆 Wertungen</h4>

            <a href="gesamtwertung.php" class="btn btn-primary btn-lg w-100 mb-2">
                📊 Gesamtwertung (Saison)
            </a>

            <a href="ewige_wertung.php" class="btn btn-dark btn-lg w-100">
                🌍 Ewige Wertung
            </a>

            <a href="rennzeiten_list.php" class="btn btn-success btn-lg w-100 mt-2">
                🏎️ Rennergebnisse
            </a>
        </div>
    </div>

    <!-- VERWALTUNG -->
    <div class="col-md-6">
        <div class="card p-3 shadow-sm h-100">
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
            <div class="row">

                <div class="col-md-3">
                    <div class="alert alert-primary">
                        Datenbank aktiv
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="alert alert-success">
                        Auswertung bereit
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="alert alert-warning">
                        Rennsystem aktiv
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="alert alert-dark">
                        DDM Tool v1
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

</body>
</html>
