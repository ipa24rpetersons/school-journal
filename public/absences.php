<?php
session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l) {
    header('Location: /?a=pieteikties');
    exit;
}

$staff = in_array($l['loma'], ['skolotajs', 'administrators'], true);
$msg = null;
$err = null;

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    try {
        $pdo->exec('SAVEPOINT ievade');

        if ($staff && $act === 'add_absence') {
            $st = $pdo->prepare(
                'INSERT INTO kavejumi (skolens_id, prieksmets_id, datums, skola_id)
                 VALUES (?, ?, ?, ?)'
            );
            $st->execute([
                (int)($_POST['skolens_id'] ?? 0),
                (int)($_POST['prieksmets_id'] ?? 0),
                $_POST['datums'] ?? date('Y-m-d'),
                $l['skola_id'],
            ]);
            $msg = 'Kavējums saglabāts';
        } elseif ($staff && $act === 'set_excused') {
            $st = $pdo->prepare('UPDATE kavejumi SET attaisnots = ?::boolean WHERE id = ?');
            $st->execute([($_POST['value'] ?? '') === '1' ? 'true' : 'false', (int)($_POST['id'] ?? 0)]);
            $msg = $st->rowCount() ? 'Kavējums atjaunināts' : 'Kavējums netika atrasts';
        } elseif ($act === 'add_excuse') {
            $st = $pdo->prepare(
                'INSERT INTO attaisinajumi (skola_id, skolens_id, datums_no, datums_lidz, iemesls, iesniedza_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $l['skola_id'],
                (int)($_POST['skolens_id'] ?? 0),
                $_POST['datums_no'] ?? '',
                $_POST['datums_lidz'] ?? '',
                trim($_POST['iemesls'] ?? ''),
                $l['id'],
            ]);
            $msg = 'Attaisinājums saglabāts. Kavējumi šajā periodā ir atzīmēti kā attaisināti.';
        }

        $pdo->exec('RELEASE SAVEPOINT ievade');
    } catch (PDOException $e) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ievade');
        $code = $e->getCode();
        if ($code === '23505') {
            $err = 'Šāds kavējums jau ir ierakstīts';
        } elseif ($code === '23503') {
            $err = 'Skolēns vai priekšmets nepieder šai skolai';
        } elseif ($code === '23514') {
            $err = 'Pārbaudi datumus un iemeslu (vismaz 3 simboli, beigu datums nav pirms sākuma)';
        } elseif ($code === '42501') {
            $err = 'Nav tiesību veikt šo darbību';
        } else {
            $err = 'Neizdevās saglabāt';
        }
    }
}

$f_class   = (int)($_GET['klase'] ?? 0);
$f_subject = (int)($_GET['prieksmets'] ?? 0);
$f_status  = $_GET['statuss'] ?? '';
$f_from    = $_GET['no'] ?? '';
$f_to      = $_GET['lidz'] ?? '';
$f_q       = trim($_GET['q'] ?? '');
$page      = max(1, (int)($_GET['lpp'] ?? 1));
$per_page  = 20;

if (!in_array($f_status, ['', '0', '1'], true)) {
    $f_status = '';
}
$date_ok = function ($d) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;
};
if (!$date_ok($f_from)) $f_from = '';
if (!$date_ok($f_to))   $f_to = '';

$where = [];
$params = [];
if ($staff && $f_class > 0) {
    $where[] = 's.klase_id = ?';
    $params[] = $f_class;
}
if ($f_subject > 0) {
    $where[] = 'v.prieksmets_id = ?';
    $params[] = $f_subject;
}
if ($f_status !== '') {
    $where[] = 'v.attaisnots = ?::boolean';
    $params[] = $f_status === '1' ? 'true' : 'false';
}
if ($f_from !== '') {
    $where[] = 'v.datums >= ?::date';
    $params[] = $f_from;
}
if ($f_to !== '') {
    $where[] = 'v.datums <= ?::date';
    $params[] = $f_to;
}
if ($staff && $f_q !== '') {
    $where[] = 's.pilns_vards ILIKE ?';
    $params[] = '%' . $f_q . '%';
}
$where_sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$from_sql = ' FROM kavejumi v
       JOIN skoleni s    ON s.id = v.skolens_id
       JOIN klases k     ON k.id = s.klase_id
       JOIN prieksmeti p ON p.id = v.prieksmets_id';

$st = $pdo->prepare('SELECT count(*), count(*) FILTER (WHERE v.attaisnots)' . $from_sql . $where_sql);
$st->execute($params);
[$total, $total_excused] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
$total_unexcused = $total - $total_excused;

$pages = max(1, (int)ceil($total / $per_page));
if ($page > $pages) $page = $pages;
$offset = ($page - 1) * $per_page;

$st = $pdo->prepare(
    'SELECT v.id, s.pilns_vards, k.nosaukums, p.nosaukums, v.datums, v.attaisnots' . $from_sql . $where_sql .
    ' ORDER BY v.datums DESC, v.id DESC LIMIT ' . $per_page . ' OFFSET ' . $offset
);
$st->execute($params);
$absences = $st->fetchAll(PDO::FETCH_NUM);

$subjects = $pdo->query('SELECT id, nosaukums FROM prieksmeti ORDER BY nosaukums')->fetchAll(PDO::FETCH_NUM);
$classes = [];
if ($staff) {
    $classes = $pdo->query('SELECT id, nosaukums FROM klases ORDER BY length(nosaukums), nosaukums')->fetchAll(PDO::FETCH_NUM);
}

$excuses = $pdo->query(
    'SELECT s.pilns_vards, a.datums_no, a.datums_lidz, a.iemesls
       FROM attaisinajumi a
       JOIN skoleni s ON s.id = a.skolens_id
      ORDER BY a.id DESC
      LIMIT 30'
)->fetchAll(PDO::FETCH_NUM);

if ($staff) {
    $students = $pdo->query(
        'SELECT s.id, s.pilns_vards, k.nosaukums
           FROM skoleni s JOIN klases k ON k.id = s.klase_id
          ORDER BY k.nosaukums, s.pilns_vards
          LIMIT 300'
    )->fetchAll(PDO::FETCH_NUM);
} else {
    $students = $pdo->query(
        'SELECT s.id, s.pilns_vards, k.nosaukums
           FROM skoleni s JOIN klases k ON k.id = s.klase_id
          WHERE s.id IN (SELECT pasreizejais_skolens_ids())
          ORDER BY s.pilns_vards'
    )->fetchAll(PDO::FETCH_NUM);
}
$pdo->commit();

$base_query = array_filter([
    'klase'      => $f_class ?: '',
    'prieksmets' => $f_subject ?: '',
    'statuss'    => $f_status,
    'no'         => $f_from,
    'lidz'       => $f_to,
    'q'          => $f_q,
], function ($v) {
    return $v !== '';
});
$page_url = function (int $p) use ($base_query) {
    return '/absences.php?' . http_build_query($base_query + ['lpp' => $p]);
};
$filters_on = count($base_query) > 0;
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kavējumi</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <?php require __DIR__ . '/../app/nav.php'; ?>

  <div class="page-head">
    <h1>Kavējumi</h1>
  </div>

  <?php if ($msg): ?><p style="color:green"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p style="color:red"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <div class="stats">
    <div class="stat"><span><?= $total ?></span>Kopā</div>
    <div class="stat"><span><?= $total_excused ?></span>Attaisināti</div>
    <div class="stat"><span><?= $total_unexcused ?></span>Neattaisināti</div>
  </div>

  <form method="get" class="filters">
    <?php if ($staff): ?>
      <label>Klase
        <select name="klase">
          <option value="0">Visas klases</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int)$c[0] ?>" <?= (int)$c[0] === $f_class ? 'selected' : '' ?>><?= htmlspecialchars($c[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Skolēns
        <input type="search" name="q" value="<?= htmlspecialchars($f_q) ?>" placeholder="Vārds...">
      </label>
    <?php endif; ?>
    <label>Priekšmets
      <select name="prieksmets">
        <option value="0">Visi</option>
        <?php foreach ($subjects as $sj): ?>
          <option value="<?= (int)$sj[0] ?>" <?= (int)$sj[0] === $f_subject ? 'selected' : '' ?>><?= htmlspecialchars($sj[1]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Statuss
      <select name="statuss">
        <option value="">Visi</option>
        <option value="0" <?= $f_status === '0' ? 'selected' : '' ?>>Neattaisināti</option>
        <option value="1" <?= $f_status === '1' ? 'selected' : '' ?>>Attaisināti</option>
      </select>
    </label>
    <label>No <input type="date" name="no" value="<?= htmlspecialchars($f_from) ?>"></label>
    <label>Līdz <input type="date" name="lidz" value="<?= htmlspecialchars($f_to) ?>"></label>
    <div class="filter-actions">
      <button type="submit">Rādīt</button>
      <?php if ($filters_on): ?><a href="/absences.php">Notīrīt</a><?php endif; ?>
    </div>
  </form>

  <?php if (!$absences): ?>
    <p class="muted">Pēc šiem filtriem kavējumu nav.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Skolēns</th><th>Klase</th><th>Priekšmets</th><th>Datums</th><th>Statuss</th>
          <?php if ($staff): ?><th></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($absences as $r): ?>
          <tr>
            <td class="strong"><?= htmlspecialchars($r[1]) ?></td>
            <td><?= htmlspecialchars($r[2]) ?></td>
            <td><?= htmlspecialchars($r[3]) ?></td>
            <td><?= htmlspecialchars($r[4]) ?></td>
            <td><span class="tag <?= $r[5] ? 'tag-ok' : 'tag-no' ?>"><?= $r[5] ? 'Attaisināts' : 'Neattaisināts' ?></span></td>
            <?php if ($staff): ?>
              <td>
                <form method="post" class="row-form">
                  <input type="hidden" name="act" value="set_excused">
                  <input type="hidden" name="id" value="<?= (int)$r[0] ?>">
                  <input type="hidden" name="value" value="<?= $r[5] ? '0' : '1' ?>">
                  <button type="submit" class="btn-small"><?= $r[5] ? 'Atcelt' : 'Attaisināt' ?></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="pager">
    <?php if ($page > 1): ?><a href="<?= htmlspecialchars($page_url($page - 1)) ?>">← Iepriekšējā</a><?php else: ?><span></span><?php endif; ?>
    <span class="muted">Lapa <?= $page ?> no <?= $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= htmlspecialchars($page_url($page + 1)) ?>">Nākamā →</a><?php else: ?><span></span><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($staff): ?>
  <details class="fold">
    <summary>Pievienot kavējumu</summary>
    <form method="post">
      <input type="hidden" name="act" value="add_absence">
      <p><label>Skolēns
        <select name="skolens_id" required>
          <?php foreach ($students as $s): ?>
            <option value="<?= (int)$s[0] ?>"><?= htmlspecialchars($s[2] . ' – ' . $s[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label></p>
      <p><label>Priekšmets
        <select name="prieksmets_id" required>
          <?php foreach ($subjects as $p): ?>
            <option value="<?= (int)$p[0] ?>"><?= htmlspecialchars($p[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label></p>
      <p><label>Datums <input type="date" name="datums" value="<?= date('Y-m-d') ?>" required></label></p>
      <button type="submit">Saglabāt</button>
    </form>
  </details>
  <?php endif; ?>

  <details class="fold">
    <summary>Iesniegt attaisinājumu</summary>
    <form method="post">
      <input type="hidden" name="act" value="add_excuse">
      <p><label>Skolēns
        <select name="skolens_id" required>
          <?php foreach ($students as $s): ?>
            <option value="<?= (int)$s[0] ?>"><?= htmlspecialchars($staff ? $s[2] . ' – ' . $s[1] : $s[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label></p>
      <p><label>Kavēts no <input type="date" name="datums_no" value="<?= date('Y-m-d') ?>" required></label></p>
      <p><label>Kavēts līdz <input type="date" name="datums_lidz" value="<?= date('Y-m-d') ?>" required></label></p>
      <p><label>Iemesls <textarea name="iemesls" rows="3" maxlength="500" required></textarea></label></p>
      <button type="submit">Iesniegt</button>
    </form>
  </details>

  <details class="fold">
    <summary>Iesniegtie attaisinājumi (<?= count($excuses) ?>)</summary>
    <?php if (!$excuses): ?>
      <p class="muted">Attaisinājumu nav.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Skolēns</th><th>No</th><th>Līdz</th><th>Iemesls</th></tr></thead>
        <tbody>
          <?php foreach ($excuses as $e): ?>
            <tr>
              <td class="strong"><?= htmlspecialchars($e[0]) ?></td>
              <td><?= htmlspecialchars($e[1]) ?></td>
              <td><?= htmlspecialchars($e[2]) ?></td>
              <td><?= htmlspecialchars($e[3]) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </details>
</body>
</html>