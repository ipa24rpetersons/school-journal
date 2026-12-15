<?php
session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l || $l['loma'] !== 'administrators') {
    http_response_code(403);
    exit('Nav tiesību');
}

$msg = null;
$err = null;

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

$st = $pdo->prepare('SELECT lietotajs_visas_skolas(?)');
$st->execute([(int)$l['id']]);
$all_schools = (bool)$st->fetchColumn();

$schools = [];
if ($all_schools) {
    $schools = $pdo->query('SELECT id, nosaukums FROM visu_skolu_saraksts()')->fetchAll(PDO::FETCH_NUM);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'switch' && $all_schools) {
        $new_id = (int)($_POST['skola_id'] ?? 0);
        $valid = array_map('intval', array_column($schools, 0));
        if (in_array($new_id, $valid, true)) {
            $pdo->commit();
            $_SESSION['lietotajs']['skola_id'] = $new_id;
            header('Location: /admin.php');
            exit;
        }
        $err = 'Nezināma skola';
    }

    if ($act === 'add_teacher') {
        $name  = trim($_POST['vards'] ?? '');
        $email = trim($_POST['epasts'] ?? '');
        $pass  = $_POST['parole'] ?? '';

        if (mb_strlen($name) < 3) {
            $err = 'Ievadi skolotāja vārdu un uzvārdu';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'E-pasta adrese nav pareiza';
        } elseif (strlen($pass) < 8) {
            $err = 'Parolei jābūt vismaz 8 simboliem';
        } else {
            try {
                $pdo->exec('SAVEPOINT ievade');

                $st = $pdo->prepare('INSERT INTO skolotaji (pilns_vards, epasts, skola_id) VALUES (?, ?, ?) RETURNING id');
                $st->execute([$name, $email, $l['skola_id']]);
                $teacher_id = (int)$st->fetchColumn();

                $st = $pdo->prepare(
                    "INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolotajs_id)
                     VALUES (?, ?, ?, 'skolotajs', ?)"
                );
                $st->execute([$l['skola_id'], $email, password_hash($pass, PASSWORD_DEFAULT), $teacher_id]);

                $pdo->exec('RELEASE SAVEPOINT ievade');
                $msg = 'Konts izveidots. ' . $name . ' var pieteikties ar ' . $email;
            } catch (PDOException $e) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ievade');
                $code = $e->getCode();
                if ($code === '23505') {
                    $err = 'Šāds e-pasts jau tiek izmantots';
                } elseif ($code === '42501') {
                    $err = 'Nav tiesību veikt šo darbību';
                } else {
                    $err = 'Neizdevās izveidot kontu';
                }
            }
        }
    }
}

$school_name = $pdo->query('SELECT nosaukums FROM skolas')->fetchColumn();

$teachers = $pdo->query(
    'SELECT t.pilns_vards, t.epasts,
            (SELECT count(*) FROM lietotaji l WHERE l.skolotajs_id = t.id) AS konti
       FROM skolotaji t
      ORDER BY t.pilns_vards'
)->fetchAll(PDO::FETCH_NUM);
$pdo->commit();
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrēšana</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <?php require __DIR__ . '/../app/nav.php'; ?>

  <div class="page-head">
    <h1>Administrēšana</h1>
  </div>

  <?php if ($msg): ?><p style="color:green"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p style="color:red"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <div class="two-col">
    <div>
      <h2>Aktīvā skola</h2>
      <?php if ($all_schools): ?>
        <form method="post">
          <input type="hidden" name="act" value="switch">
          <p><label>Skola
            <select name="skola_id" onchange="this.form.submit()">
              <?php foreach ($schools as $s): ?>
                <option value="<?= (int)$s[0] ?>" <?= (int)$s[0] === (int)$l['skola_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s[1]) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label></p>
          <noscript><button type="submit">Pārslēgt</button></noscript>
          <p class="muted">Atzīmes, kavējumi un stundu saraksts rādīs izvēlēto skolu.</p>
        </form>
      <?php else: ?>
        <p>Tava skola: <b><?= htmlspecialchars((string)$school_name) ?></b></p>
      <?php endif; ?>
    </div>

    <div>
      <h2>Pievienot skolotāju</h2>
      <form method="post" autocomplete="off">
        <input type="hidden" name="act" value="add_teacher">
        <p class="muted">Skola: <?= htmlspecialchars((string)$school_name) ?></p>
        <p><label>Vārds un uzvārds <input type="text" name="vards" required maxlength="100"></label></p>
        <p><label>E-pasts (pieteikšanās vārds) <input type="email" name="epasts" required></label></p>
        <p><label>Sākuma parole (vismaz 8 simboli) <input type="text" name="parole" required minlength="8"></label></p>
        <button type="submit">Izveidot kontu</button>
      </form>
    </div>
  </div>

  <h2>Skolotāji (<?= count($teachers) ?>)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Vārds</th><th>E-pasts</th><th>Konts</th></tr></thead>
      <tbody>
        <?php foreach ($teachers as $t): ?>
          <tr>
            <td class="strong"><?= htmlspecialchars($t[0]) ?></td>
            <td><?= htmlspecialchars($t[1]) ?></td>
            <td><?= (int)$t[2] > 0 ? 'ir' : 'nav' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>