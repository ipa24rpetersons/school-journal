<?php
session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l) {
    header('Location: /?a=pieteikties');
    exit;
}

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

$klases = $pdo->query('SELECT id, nosaukums FROM klases ORDER BY nosaukums')->fetchAll(PDO::FETCH_NUM);
$klase_id = (int)($_GET['klase'] ?? ($klases[0][0] ?? 0));

$st = $pdo->prepare(
    'SELECT t.nedelas_diena, t.stundas_nr, p.nosaukums, sk.pilns_vards
       FROM stundu_saraksts t
       JOIN prieksmeti p ON p.id = t.prieksmets_id
       JOIN skolotaji sk ON sk.id = t.skolotajs_id
      WHERE t.klase_id = ?'
);
$st->execute([$klase_id]);

$tabula = [];
foreach ($st->fetchAll(PDO::FETCH_NUM) as $r) {
    $tabula[$r[1]][$r[0]] = $r[2] . ' (' . $r[3] . ')';
}
$pdo->commit();

$dienas = [1 => 'Pirmdiena', 2 => 'Otrdiena', 3 => 'Trešdiena', 4 => 'Ceturtdiena', 5 => 'Piektdiena'];
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <link rel="stylesheet" href="/style.css">
  <title>Stundu saraksts</title>
</head>
<body>
  <p><a href="/?a=atzimes">← Atzīmes</a> | <a href="/?a=iziet">Iziet</a></p>
  <h1>Stundu saraksts</h1>

  <form method="get">
    <label>Klase
      <select name="klase" onchange="this.form.submit()">
        <?php foreach ($klases as $k): ?>
          <option value="<?= (int)$k[0] ?>" <?= $k[0] == $klase_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($k[1]) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button type="submit">Rādīt</button></noscript>
  </form>

  <table border="1" cellpadding="4">
    <tr><th>Stunda</th>
      <?php foreach ($dienas as $d): ?><th><?= $d ?></th><?php endforeach; ?>
    </tr>
    <?php for ($nr = 1; $nr <= 6; $nr++): ?>
      <tr>
        <td><?= $nr ?></td>
        <?php foreach ($dienas as $nr_d => $d): ?>
          <td><?= htmlspecialchars($tabula[$nr][$nr_d] ?? '') ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endfor; ?>
  </table>
</body>
</html>