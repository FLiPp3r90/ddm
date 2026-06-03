<?php
require_once __DIR__ . '/database.php';

$sql = "
    SELECT
        p.ID,
        p.Vorname,
        p.Nachname,
        p.Aktiv,
        v.VereinName
    FROM personal p
    LEFT JOIN vereine v ON p.VID = v.VereinID
    ORDER BY p.Vorname, p.Nachname
";

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL-Fehler: " . $mysqli->error);
}
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Fahrer verwalten</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

    <h1>Fahrer verwalten</h1>

    <div class="mb-3">
        <a href="personal_edit.php" class="btn btn-success">
            Neuen Fahrer anlegen
        </a>
    </div>

    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>Vorname</th>
                <th>Nachname</th>
                <th>Verein</th>
                <th>Aktiv</th>
                <th width="220">Aktion</th>
            </tr>
        </thead>
        <tbody>

        <?php while ($row = $res->fetch_assoc()): ?>

            <tr>
                <td><?= htmlspecialchars($row['Vorname']) ?></td>
                <td><?= htmlspecialchars($row['Nachname']) ?></td>
                <td><?= htmlspecialchars($row['VereinName'] ?? '-') ?></td>
                <td><?= $row['Aktiv'] ? 'Ja' : 'Nein' ?></td>

                <td>
                    <a href="personal_edit.php?id=<?= $row['ID'] ?>"
                       class="btn btn-sm btn-primary">
                        Bearbeiten
                    </a>

                    <form method="post"
                          action="personal_delete.php"
                          style="display:inline-block"
                          onsubmit="return confirm('Fahrer wirklich löschen?');">

                        <input type="hidden"
                               name="id"
                               value="<?= $row['ID'] ?>">

                        <button type="submit"
                                class="btn btn-sm btn-danger">
                            Löschen
                        </button>
                    </form>
                </td>
            </tr>

        <?php endwhile; ?>

        </tbody>
    </table>

</body>
</html>