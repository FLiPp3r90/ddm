<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>DDM Verwaltung</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f5f6f8;
    }
    .card-box {
      transition: 0.2s ease-in-out;
    }
    .card-box:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
  </style>
</head>
<body class="container py-5">

<h1 class="mb-4">DDM Verwaltungssystem</h1>
<p class="text-muted mb-4">Auswahl der Module</p>

<div class="row g-4">

  <!-- PERSONAL -->
  <div class="col-md-3">
    <div class="card card-box text-center p-4">
      <h4>Personal</h4>
      <p class="text-muted">Fahrer verwalten</p>
      <a href="personal_list.php" class="btn btn-primary w-100">
        Öffnen
      </a>
    </div>
  </div>

  <!-- RENNEN -->
  <div class="col-md-3">
    <div class="card card-box text-center p-4">
      <h4>Rennen</h4>
      <p class="text-muted">Events & Ergebnisse</p>
      <a href="rennen_list.php" class="btn btn-primary w-100">
        Öffnen
      </a>
    </div>
  </div>

  <!-- RENNORTE -->
  <div class="col-md-3">
    <div class="card card-box text-center p-4">
      <h4>Rennorte</h4>
      <p class="text-muted">Strecken verwalten</p>
      <a href="rennorte_list.php" class="btn btn-primary w-100">
        Öffnen
      </a>
    </div>
  </div>

  <!-- VEREINE -->
  <div class="col-md-3">
    <div class="card card-box text-center p-4">
      <h4>Vereine</h4>
      <p class="text-muted">Teams verwalten</p>
      <a href="vereine_list.php" class="btn btn-primary w-100">
        Öffnen
      </a>
    </div>
  </div>

</div>

<hr class="my-5">

<div class="text-muted">
  <small>
    DDM Verwaltungssystem – Admin Oberfläche
  </small>
</div>

</body>
</html>