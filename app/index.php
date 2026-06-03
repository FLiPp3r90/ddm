<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>DDM Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
        background: #f8f9fa;
    }

    .card {
        border-radius: 12px;
    }

    .btn-lg {
        padding: 15px;
        font-size: 18px;
    }
  </style>
</head>

<body class="container mt-5">

<h1 class="mb-4">DDM Verwaltung</h1>

<div class="row g-3">

    <!-- WERTUNGEN -->
    <div class="col-md-6">
        <div class="card p-3 shadow-sm">
            <h4>🏆 Wertungen</h4>

            <a href="gesamtwertung.php" class="btn btn-primary btn-lg w-100 mb-2">
                Gesamtwertung (Saison)
            </a>

            <a href="ewige_wertung.php" class="btn btn-dark btn-lg w-100">
                Ewige Wertung (All-Time)
            </a>
        </div>
    </div>

    <!-- VERWALTUNG -->
    <div class="col-md-6">
        <div class="card p-3 shadow-sm">
            <h4>⚙ Verwaltung</h4>

            <a href="personal_list.php" class="btn btn-outline-secondary w-100 mb-2">
                Fahrer (Personal)
            </a>

            <a href="vereine_list.php" class="btn btn-outline-secondary w-100 mb-2">
                Vereine
            </a>

            <a href="rennorte_list.php" class="btn btn-outline-secondary w-100 mb-2">
                Rennorte
            </a>

            <a href="rennen_list.php" class="btn btn-outline-secondary w-100">
                Rennen
            </a>
        </div>
    </div>

</div>

</body>
</html>