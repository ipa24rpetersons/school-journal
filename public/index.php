<?php
session_start();
require __DIR__ . '/../app/db.php';

$darbiba = $_GET['a'] ?? 'atzimes';
$kluda = null;

if ($darbiba === 'iziet') {
    session_destroy();
    header('Location: /?a=pieteikties');
    exit;
}

if ($darbiba === 'pieteikties') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo = savienojums();
        $st = $pdo->prepare('SELECT * FROM atrast_lietotaju(?)');
        $st->execute([trim($_POST['epasts'] ?? '')]);
        $rinda = $st->fetch(PDO::FETCH_NUM);
        $pdo->commit();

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
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pieteikšanās</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="login-page">
  <h1>Elektroniskais žurnāls</h1>
  <?php if ($kluda): ?><p style="color:red"><?= htmlspecialchars($kluda) ?></p><?php endif; ?>
  <form method="post" action="/?a=pieteikties">
    <p><label>E-pasts <input type="email" name="epasts" required autofocus></label></p>
    <p><label>Parole <input type="password" name="parole" required></label></p>
    <button type="submit">Pieteikties</button>
  </form>
</body>
</html>
    <?php
    exit;
}

$l = $_SESSION['lietotajs'] ?? null;
if (!$l) {
    header('Location: /?a=pieteikties');
    exit;
}

function average(array $a): string
{
    return count($a) ? number_format(array_sum($a) / count($a), 1) : '';
}

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

$teacher_view = in_array($l['loma'], ['skolotajs', 'administrators'], true);

$period = $_GET['periods'] ?? 'viss';
if (!in_array($period, ['viss', '30', '90'], true)) {
    $period = 'viss';
}
$subject_filter = (int)($_GET['prieksmets'] ?? 0);

$all_subjects = $pdo->query('SELECT id, nosaukums FROM prieksmeti ORDER BY nosaukums')->fetchAll(PDO::FETCH_NUM);

$klases = [];
$klase_id = 0;
$class_students = [];

if ($teacher_view) {
    $klases = $pdo->query('SELECT id, nosaukums FROM klases ORDER BY length(nosaukums), nosaukums')->fetchAll(PDO::FETCH_NUM);
    $klase_id = (int)($_GET['klase'] ?? ($klases[0][0] ?? 0));
    $st = $pdo->prepare('SELECT id, pilns_vards FROM skoleni WHERE klase_id = ? ORDER BY pilns_vards');
    $st->execute([$klase_id]);
    $class_students = $st->fetchAll(PDO::FETCH_NUM);
}

$where = [];
$params = [];
if ($teacher_view) {
    $where[] = 's.klase_id = ?';
    $params[] = $klase_id;
}
if ($subject_filter > 0) {
    $where[] = 'a.prieksmets_id = ?';
    $params[] = $subject_filter;
}
if ($period !== 'viss') {
    $where[] = 'a.datums >= CURRENT_DATE - ?::int';
    $params[] = (int)$period;
}

$sql = 'SELECT s.id, s.pilns_vards, p.id, p.nosaukums, a.atzime, a.atzimes_veids, a.datums
          FROM atzimes a
          JOIN skoleni s    ON s.id = a.skolens_id
          JOIN prieksmeti p ON p.id = a.prieksmets_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.pilns_vards, s.id, a.datums, a.id';

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_NUM);
$pdo->commit();

$students = [];
foreach ($class_students as $cs) {
    $students[$cs[0]] = ['name' => $cs[1], 'subjects' => [], 'all' => []];
}
$subjects = [];
foreach ($all_subjects as $sj) {
    if ($subject_filter === 0 || $subject_filter === (int)$sj[0]) {
        $subjects[$sj[0]] = $sj[1];
    }
}

foreach ($rows as $r) {
    [$sid, $name, $pid, $pname, $grade, $kind, $date] = $r;
    if (!isset($students[$sid])) {
        $students[$sid] = ['name' => $name, 'subjects' => [], 'all' => []];
    }
    $students[$sid]['subjects'][$pid][] = ['g' => (int)$grade, 'tip' => $date . ' · ' . $kind];
    $students[$sid]['all'][] = (int)$grade;
}
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Atzīmes</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <?php require __DIR__ . '/../app/nav.php'; ?>

  <div class="page-head">
    <h1><?= $teacher_view ? 'Atzīmes' : 'Manas atzīmes' ?></h1>
    <?php if ($teacher_view): ?>
      <a class="btn" href="/grade_add.php">Pievienot atzīmi</a>
    <?php endif; ?>
  </div>

  <form method="get" class="filters">
    <?php if ($teacher_view): ?>
      <label>Klase
        <select name="klase" onchange="this.form.submit()">
          <?php foreach ($klases as $k): ?>
            <option value="<?= (int)$k[0] ?>" <?= $k[0] == $klase_id ? 'selected' : '' ?>><?= htmlspecialchars($k[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <label>Priekšmets
      <select name="prieksmets" onchange="this.form.submit()">
        <option value="0">Visi priekšmeti</option>
        <?php foreach ($all_subjects as $sj): ?>
          <option value="<?= (int)$sj[0] ?>" <?= (int)$sj[0] === $subject_filter ? 'selected' : '' ?>><?= htmlspecialchars($sj[1]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Periods
      <select name="periods" onchange="this.form.submit()">
        <option value="viss" <?= $period === 'viss' ? 'selected' : '' ?>>Viss laiks</option>
        <option value="30" <?= $period === '30' ? 'selected' : '' ?>>Pēdējās 30 dienas</option>
        <option value="90" <?= $period === '90' ? 'selected' : '' ?>>Pēdējās 90 dienas</option>
      </select>
    </label>
    <noscript><button type="submit">Rādīt</button></noscript>
  </form>

  <?php if (!$students): ?>
    <p class="muted">Atzīmju nav.</p>
  <?php elseif ($teacher_view): ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Skolēns</th>
            <?php foreach ($subjects as $pname): ?><th><?= htmlspecialchars($pname) ?></th><?php endforeach; ?>
            <th>Vidēji</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td class="strong"><?= htmlspecialchars($s['name']) ?></td>
              <?php foreach ($subjects as $pid => $pname): ?>
                <td>
                  <?php foreach ($s['subjects'][$pid] ?? [] as $g): ?>
                    <span class="g" title="<?= htmlspecialchars($g['tip']) ?>"><?= $g['g'] ?></span>
                  <?php endforeach; ?>
                </td>
              <?php endforeach; ?>
              <td class="strong"><?= average($s['all']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <?php foreach ($students as $s): ?>
      <?php if (count($students) > 1): ?><h2><?= htmlspecialchars($s['name']) ?></h2><?php endif; ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Priekšmets</th><th>Vidēji</th><th>Atzīmes</th></tr></thead>
          <tbody>
            <?php foreach ($subjects as $pid => $pname): ?>
              <?php $list = $s['subjects'][$pid] ?? []; ?>
              <?php if (!$list) continue; ?>
              <tr>
                <td class="strong"><?= htmlspecialchars($pname) ?></td>
                <td class="strong"><?= average(array_column($list, 'g')) ?></td>
                <td>
                  <details>
                    <summary><?= count($list) ?> atzīmes</summary>
                    <div class="chips">
                      <?php foreach ($list as $g): ?>
                        <span class="g" title="<?= htmlspecialchars($g['tip']) ?>"><?= $g['g'] ?></span>
                      <?php endforeach; ?>
                    </div>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>