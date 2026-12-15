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

$absences = $pdo->query(
    'SELECT v.id, s.pilns_vards, k.nosaukums, p.nosaukums, v.datums, v.attaisnots
       FROM kavejumi v
       JOIN skoleni s    ON s.id = v.skolens_id
       JOIN klases k     ON k.id = s.klase_id
       JOIN prieksmeti p ON p.id = v.prieksmets_id
      ORDER BY v.datums DESC, v.id DESC
      LIMIT 50'
)->fetchAll(PDO::FETCH_NUM);
$absence_total = $pdo->query('SELECT count(*) FROM kavejumi')->fetchColumn();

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
    $subjects = $pdo->query('SELECT id, nosaukums FROM prieksmeti ORDER BY nosaukums')->fetchAll(PDO::FETCH_NUM);
} else {
    $students = $pdo->query(
        'SELECT s.id, s.pilns_vards, k.nosaukums
           FROM skoleni s JOIN klases k ON k.id = s.klase_id
          WHERE s.id IN (SELECT pasreizejais_skolens_ids())
          ORDER BY s.pilns_vards'
    )->fetchAll(PDO::FETCH_NUM);
}
$pdo->commit();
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
  <p>Tiesības: <b><?= htmlspecialchars(loma_nosaukums($l['loma'])) ?></b> <span class="sep">/</span> <?= (int)$l['skola_id'] ?>. skola <span class="sep">/</span> <a href="/?a=atzimes">Atzīmes</a> <a href="/absences.php">Kavējumi</a> <a href="/timetable.php">Stundu saraksts</a> <a href="/?a=iziet">Iziet</a></p>
  <div class="page-head">
    <h1>Kavējumi</h1>
  </div>

  <?php if ($msg): ?><p style="color:green"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p style="color:red"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <div class="two-col">
    <?php if ($staff): ?>
    <div>
      <h2>Pievienot kavējumu</h2>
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
    </div>
    <?php endif; ?>

    <div>
      <h2>Iesniegt attaisinājumu</h2>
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
    </div>
  </div>

  <h2>Kavējumi</h2>
  <p class="muted">Kopā: <?= (int)$absence_total ?> (jaunākie 50)</p>
  <?php if (!$absences): ?>
    <p class="muted">Kavējumu nav.</p>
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
            <td><?= $r[5] ? 'Attaisnots' : 'Neattaisnots' ?></td>
            <?php if ($staff): ?>
              <td>
                <form method="post" class="row-form">
                  <input type="hidden" name="act" value="set_excused">
                  <input type="hidden" name="id" value="<?= (int)$r[0] ?>">
                  <input type="hidden" name="value" value="<?= $r[5] ? '0' : '1' ?>">
                  <button type="submit" class="btn-small"><?= $r[5] ? 'Atcelt' : 'Attaisnot' ?></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <h2>Iesniegtie attaisnojumi</h2>
  <?php if (!$excuses): ?>
    <p class="muted">Attaisnots nav.</p>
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
</body>
</html>