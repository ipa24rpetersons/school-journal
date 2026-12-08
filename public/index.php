<?php
// public/index.php
// Pieteikšanās, iziešana un atzīmju saraksts vienā failā (sākumam).

session_start();
require __DIR__ . '/../app/db.php';

$darbiba = $_GET['a'] ?? 'atzimes';
$kluda = null;

// --- iziet ---
if ($darbiba === 'iziet') {
    session_destroy();
    header('Location: /?a=pieteikties');
    exit;
}

// --- pieteikties ---
if ($darbiba === 'pieteikties') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo = savienojums();
        $st = $pdo->prepare('SELECT * FROM atrast_lietotaju(?)');
        $st->execute([trim($_POST['epasts'] ?? '')]);
        $rinda = $st->fetch(PDO::FETCH_NUM);
        $pdo->commit();

        // Vienāds ziņojums gan nepareizam e-pastam, gan parolei
        if ($rinda && password_verify($_POST['parole'] ?? '', $rinda[2])) {
            session_regenerate_id(true);
            $_SESSION['lietotajs'] = ['id' => $rinda[0], 'skola_id' => $rinda[1], 'loma' => $rinda[3]];
            header('Location: /?a=atzimes');
            exit;
        }
        $kluda = 'Nepareizs e-pasts vai parole';
    }
    ?>
    <!DOCTYPE html>
    <html lang="lv"><head><meta charset="utf-8"><title>Pieteikšanās</title></head>
    <body>
      <h1>Elektroniskais žurnāls</h1>
      <?php if ($kluda): ?><p style="color:red"><?= htmlspecialchars($kluda) ?></p><?php endif; ?>
      <form method="post" action="/?a=pieteikties">
        <p><label>E-pasts <input type="email" name="epasts" required></label></p>
        <p><label>Parole <input type="password" name="parole" required></label></p>
        <button type="submit">Pieteikties</button>
      </form>
    </body></html>
    <?php
    exit;
}

// --- atzīmes (tikai pieteikušies) ---
$l = $_SESSION['lietotajs'] ?? null;
if (!$l) {
    header('Location: /?a=pieteikties');
    exit;
}

// RLS pati nofiltrē, ko šis lietotājs drīkst redzēt, tāpēc nav WHERE pēc skolas
$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);
$rindas = $pdo->query(
    'SELECT s.pilns_vards, p.nosaukums, a.atzime, a.atzimes_veids, a.datums
       FROM atzimes a
       JOIN skoleni s    ON s.id = a.skolens_id
       JOIN prieksmeti p ON p.id = a.prieksmets_id
      ORDER BY a.datums DESC, a.id DESC
      LIMIT 50'
)->fetchAll(PDO::FETCH_NUM);
$kopa = $pdo->query('SELECT count(*) FROM atzimes')->fetchColumn();
$pdo->commit();
?>
<!DOCTYPE html>
<html lang="lv"><head><meta charset="utf-8"><title>Atzīmes</title></head>
<body>
  <p>Loma: <b><?= htmlspecialchars($l['loma']) ?></b> | Skola: <?= (int)$l['skola_id'] ?> | <a href="/?a=iziet">Iziet</a></p>
  <h1>Atzīmes</h1>
    <?php if (in_array($l['loma'], ['skolotajs', 'administrators'], true)): ?>
    <p><a href="/grade_add.php">+ Pievienot atzīmi</a></p>
  <?php endif; ?>
  <p>Kopā redzamas: <?= (int)$kopa ?> (zemāk jaunākās 50)</p>
  <table border="1" cellpadding="4">
    <tr><th>Skolēns</th><th>Priekšmets</th><th>Atzīme</th><th>Veids</th><th>Datums</th></tr>
    <?php foreach ($rindas as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r[0]) ?></td><td><?= htmlspecialchars($r[1]) ?></td>
        <td><?= (int)$r[2] ?></td><td><?= htmlspecialchars($r[3]) ?></td><td><?= htmlspecialchars($r[4]) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>