<?php
// public/grade_add.php
// Teacher (or administrator) adds a grade.
// Duplicates are stopped by the UNIQUE constraint in the database,
// permissions are stopped by Row-Level Security.

session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l || !in_array($l['loma'], ['skolotajs', 'administrators'], true)) {
    http_response_code(403);
    exit('Nav tiesību');
}

$zinojums = null;
$kluda = null;

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Skolotājs raksta tikai savā vārdā. Administrators norāda skolotāja id.
    if ($l['loma'] === 'skolotajs') {
        $skolotajs_id = (int)$pdo->query('SELECT pasreizejais_skolotajs_id()')->fetchColumn();
    } else {
        $skolotajs_id = (int)($_POST['skolotajs_id'] ?? 0);
    }

    $skolens_id    = (int)($_POST['skolens_id'] ?? 0);
    $prieksmets_id = (int)($_POST['prieksmets_id'] ?? 0);
    $atzime        = (int)($_POST['atzime'] ?? 0);
    $veids         = $_POST['veids'] ?? 'ikdienas';
    $datums        = $_POST['datums'] ?? date('Y-m-d');

    if (!in_array($veids, ['ikdienas', 'tests', 'eksamens'], true)) {
        $veids = 'ikdienas';
    }

    try {
        // SAVEPOINT, lai kļūda neatceļ visu transakciju (un app.* iestatījumus)
        $pdo->exec('SAVEPOINT ievade');
        $st = $pdo->prepare(
            'INSERT INTO atzimes (skolens_id, prieksmets_id, skolotajs_id, atzime, atzimes_veids, datums, skola_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$skolens_id, $prieksmets_id, $skolotajs_id, $atzime, $veids, $datums, $l['skola_id']]);
        $pdo->exec('RELEASE SAVEPOINT ievade');
        $zinojums = 'Atzīme saglabāta';
    } catch (PDOException $e) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ievade');
        $kods = $e->getCode();
        if ($kods === '23505') {
            $kluda = 'Šāda atzīme (skolēns, priekšmets, datums, veids) jau eksistē';
        } elseif ($kods === '23503') {
            $kluda = 'Skolēns, priekšmets vai skolotājs nepieder šai skolai';
        } elseif ($kods === '23514') {
            $kluda = 'Atzīmei jābūt no 1 līdz 10';
        } elseif ($kods === '42501') {
            $kluda = 'Nav tiesību ierakstīt šo atzīmi';
        } else {
            $kluda = 'Neizdevās saglabāt atzīmi';
        }
    }
}

// Saraksti izvēlnēm (RLS jau ierobežo uz šīs skolas datiem)
$skoleni = $pdo->query(
    'SELECT s.id, s.pilns_vards, k.nosaukums
       FROM skoleni s JOIN klases k ON k.id = s.klase_id
      ORDER BY k.nosaukums, s.pilns_vards
      LIMIT 300'
)->fetchAll(PDO::FETCH_NUM);

$prieksmeti = $pdo->query(
    'SELECT id, nosaukums FROM prieksmeti ORDER BY nosaukums'
)->fetchAll(PDO::FETCH_NUM);

$pdo->commit();
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <title>Pievienot atzīmi</title>
</head>
<body>
  <p><a href="/?a=atzimes">← Atzīmes</a> | <a href="/?a=iziet">Iziet</a></p>
  <h1>Pievienot atzīmi</h1>

  <?php if ($zinojums): ?>
    <p style="color:green"><?= htmlspecialchars($zinojums) ?></p>
  <?php endif; ?>
  <?php if ($kluda): ?>
    <p style="color:red"><?= htmlspecialchars($kluda) ?></p>
  <?php endif; ?>

  <form method="post">
    <p><label>Skolēns
      <select name="skolens_id" required>
        <?php foreach ($skoleni as $s): ?>
          <option value="<?= (int)$s[0] ?>">
            <?= htmlspecialchars($s[2] . ' – ' . $s[1] . ' (#' . $s[0] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label></p>

    <p><label>Priekšmets
      <select name="prieksmets_id" required>
        <?php foreach ($prieksmeti as $p): ?>
          <option value="<?= (int)$p[0] ?>"><?= htmlspecialchars($p[1]) ?></option>
        <?php endforeach; ?>
      </select>
    </label></p>

    <?php if ($l['loma'] === 'administrators'): ?>
      <p><label>Skolotāja id
        <input type="number" name="skolotajs_id" required>
      </label></p>
    <?php endif; ?>

    <p><label>Atzīme (1-10)
      <input type="number" name="atzime" min="1" max="10" required>
    </label></p>

    <p><label>Veids
      <select name="veids">
        <option value="ikdienas">ikdienas</option>
        <option value="tests">tests</option>
        <option value="eksamens">eksamens</option>
      </select>
    </label></p>

    <p><label>Datums
      <input type="date" name="datums" value="<?= date('Y-m-d') ?>" required>
    </label></p>

    <button type="submit">Saglabāt</button>
  </form>
</body>
</html>