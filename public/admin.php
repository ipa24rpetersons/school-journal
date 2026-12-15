<?php
session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l || $l['loma'] !== 'administrators') {
    http_response_code(403);
    exit('Nav tiesību');
}

function check_credentials(string $email, string $pass): ?string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'E-pasta adrese nav pareiza';
    }
    if (strlen($pass) < 8) {
        return 'Parolei jābūt vismaz 8 simboliem';
    }
    return null;
}

function db_error(PDOException $e): string
{
    $code = $e->getCode();
    if ($code === '23505') {
        return 'Šāds e-pasts jau tiek izmantots';
    }
    if ($code === '23503') {
        return 'Dati nepieder šai skolai';
    }
    if ($code === '42501') {
        return 'Nav tiesību veikt šo darbību';
    }
    return 'Neizdevās saglabāt';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $all_schools) {
    $wanted = (int)($_POST['skola_id'] ?? 0);
    $valid = array_map('intval', array_column($schools, 0));
    if ($wanted > 0 && $wanted !== (int)$l['skola_id'] && in_array($wanted, $valid, true)) {
        $pdo->commit();
        $l['skola_id'] = $wanted;
        $_SESSION['lietotajs']['skola_id'] = $wanted;
        $pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'switch') {
        $pdo->commit();
        header('Location: /admin.php');
        exit;
    }

    try {
        $pdo->exec('SAVEPOINT ievade');

        if ($act === 'add_teacher') {
            $name = trim($_POST['vards'] ?? '');
            $email = trim($_POST['epasts'] ?? '');
            $pass = $_POST['parole'] ?? '';
            $problem = mb_strlen($name) < 3 ? 'Ievadi vārdu un uzvārdu' : check_credentials($email, $pass);

            if ($problem) {
                $err = $problem;
            } else {
                $st = $pdo->prepare('INSERT INTO skolotaji (pilns_vards, epasts, skola_id) VALUES (?, ?, ?) RETURNING id');
                $st->execute([$name, $email, $l['skola_id']]);
                $teacher_id = (int)$st->fetchColumn();

                $st = $pdo->prepare(
                    "INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolotajs_id)
                     VALUES (?, ?, ?, 'skolotajs', ?)"
                );
                $st->execute([$l['skola_id'], $email, password_hash($pass, PASSWORD_DEFAULT), $teacher_id]);
                $msg = 'Skolotāja konts izveidots: ' . $email;
            }
        } elseif ($act === 'add_student') {
            $name = trim($_POST['vards'] ?? '');
            $email = trim($_POST['epasts'] ?? '');
            $pass = $_POST['parole'] ?? '';
            $class_post = (int)($_POST['klase_id'] ?? 0);
            $problem = mb_strlen($name) < 3 ? 'Ievadi vārdu un uzvārdu' : check_credentials($email, $pass);

            if ($problem) {
                $err = $problem;
            } else {
                $st = $pdo->prepare('INSERT INTO skoleni (pilns_vards, klase_id, skola_id) VALUES (?, ?, ?) RETURNING id');
                $st->execute([$name, $class_post, $l['skola_id']]);
                $student_id = (int)$st->fetchColumn();

                $st = $pdo->prepare(
                    "INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolens_id)
                     VALUES (?, ?, ?, 'skolens', ?)"
                );
                $st->execute([$l['skola_id'], $email, password_hash($pass, PASSWORD_DEFAULT), $student_id]);
                $msg = 'Skolēns pievienots, konts: ' . $email;
            }
        } elseif ($act === 'student_account') {
            $email = trim($_POST['epasts'] ?? '');
            $pass = $_POST['parole'] ?? '';
            $problem = check_credentials($email, $pass);

            if ($problem) {
                $err = $problem;
            } else {
                $st = $pdo->prepare(
                    "INSERT INTO lietotaji (skola_id, epasts, paroles_hash, loma, skolens_id)
                     SELECT ?::int, ?::text, ?::text, 'skolens', s.id
                       FROM skoleni s
                      WHERE s.id = ?::int
                        AND NOT EXISTS (SELECT 1 FROM lietotaji x WHERE x.skolens_id = s.id)"
                );
                $st->execute([
                    $l['skola_id'],
                    $email,
                    password_hash($pass, PASSWORD_DEFAULT),
                    (int)($_POST['skolens_id'] ?? 0),
                ]);
                $msg = $st->rowCount() ? 'Skolēna konts izveidots: ' . $email : null;
                $err = $st->rowCount() ? null : 'Šim skolēnam konts jau ir';
            }
        } elseif ($act === 'reset_password') {
            $email = trim($_POST['epasts'] ?? '');
            $pass = $_POST['parole'] ?? '';

            if (strlen($pass) < 8) {
                $err = 'Parolei jābūt vismaz 8 simboliem';
            } else {
                $st = $pdo->prepare("UPDATE lietotaji SET paroles_hash = ? WHERE epasts = ? AND loma <> 'administrators'");
                $st->execute([password_hash($pass, PASSWORD_DEFAULT), $email]);
                $msg = $st->rowCount() ? 'Parole nomainīta lietotājam ' . $email : null;
                $err = $st->rowCount() ? null : 'Lietotājs ar šādu e-pastu nav atrasts šajā skolā';
            }
        }

        $pdo->exec('RELEASE SAVEPOINT ievade');
    } catch (PDOException $e) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ievade');
        $err = db_error($e);
        $msg = null;
    }
}

$school_name = (string)$pdo->query('SELECT nosaukums FROM skolas')->fetchColumn();

$classes = $pdo->query('SELECT id, nosaukums FROM klases ORDER BY length(nosaukums), nosaukums')->fetchAll(PDO::FETCH_NUM);
$class_id = (int)($_GET['klase'] ?? ($classes[0][0] ?? 0));

$st = $pdo->prepare(
    'SELECT s.id, s.pilns_vards,
            EXISTS (SELECT 1 FROM lietotaji x WHERE x.skolens_id = s.id)
       FROM skoleni s
      WHERE s.klase_id = ?
      ORDER BY s.pilns_vards'
);
$st->execute([$class_id]);
$students = $st->fetchAll(PDO::FETCH_NUM);
$without_account = array_filter($students, function ($s) {
    return !$s[2];
});

$teachers = $pdo->query(
    'SELECT t.pilns_vards, t.epasts,
            (SELECT count(*) FROM lietotaji x WHERE x.skolotajs_id = t.id)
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
                <option value="<?= (int)$s[0] ?>" <?= (int)$s[0] === (int)$l['skola_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s[1]) ?></option>
              <?php endforeach; ?>
            </select>
          </label></p>
          <noscript><button type="submit">Pārslēgt</button></noscript>
          <p class="muted">Atzīmes, kavējumi un stundu saraksts rādīs izvēlēto skolu.</p>
        </form>
      <?php else: ?>
        <p>Tava skola: <b><?= htmlspecialchars($school_name) ?></b></p>
      <?php endif; ?>
    </div>

    <div>
      <h2>Pievienot skolotāju</h2>
      <form method="post" autocomplete="off">
        <input type="hidden" name="act" value="add_teacher">
        <?php if ($all_schools): ?>
          <p><label>Kurā skolā strādās
            <select name="skola_id">
              <?php foreach ($schools as $s): ?>
                <option value="<?= (int)$s[0] ?>" <?= (int)$s[0] === (int)$l['skola_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s[1]) ?></option>
              <?php endforeach; ?>
            </select>
          </label></p>
        <?php else: ?>
          <p class="muted">Skola: <?= htmlspecialchars($school_name) ?></p>
        <?php endif; ?>
        <p><label>Vārds un uzvārds <input type="text" name="vards" required maxlength="100"></label></p>
        <p><label>E-pasts (pieteikšanās vārds) <input type="email" name="epasts" required></label></p>
        <p><label>Sākuma parole (vismaz 8 simboli) <input type="text" name="parole" required minlength="8"></label></p>
        <button type="submit">Izveidot kontu</button>
      </form>
    </div>
  </div>

  <h2>Skolēni</h2>
  <form method="get" class="filters">
    <label>Klase (<?= htmlspecialchars($school_name) ?>)
      <select name="klase" onchange="this.form.submit()">
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int)$c[0] ?>" <?= (int)$c[0] === $class_id ? 'selected' : '' ?>><?= htmlspecialchars($c[1]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button type="submit">Rādīt</button></noscript>
  </form>

  <p class="muted"><?= count($students) ?> skolēni, <?= count($without_account) ?> bez konta</p>

  <details class="fold">
    <summary>Skolēnu saraksts</summary>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Vārds</th><th>Konts</th></tr></thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td class="strong"><?= htmlspecialchars($s[1]) ?></td>
              <td><span class="tag <?= $s[2] ? 'tag-ok' : 'tag-no' ?>"><?= $s[2] ? 'ir' : 'nav' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>

  <details class="fold">
    <summary>Pievienot jaunu skolēnu ar kontu</summary>
    <form method="post" autocomplete="off">
      <input type="hidden" name="act" value="add_student">
      <p><label>Klase
        <select name="klase_id">
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int)$c[0] ?>" <?= (int)$c[0] === $class_id ? 'selected' : '' ?>><?= htmlspecialchars($c[1]) ?></option>
          <?php endforeach; ?>
        </select>
      </label></p>
      <p><label>Vārds un uzvārds <input type="text" name="vards" required maxlength="100"></label></p>
      <p><label>E-pasts <input type="email" name="epasts" required></label></p>
      <p><label>Sākuma parole (vismaz 8 simboli) <input type="text" name="parole" required minlength="8"></label></p>
      <button type="submit">Pievienot skolēnu</button>
    </form>
  </details>

  <details class="fold">
    <summary>Izveidot kontu esošam skolēnam (izvēlētā klase)</summary>
    <?php if (!$without_account): ?>
      <p class="muted">Visiem šīs klases skolēniem konts jau ir.</p>
    <?php else: ?>
      <form method="post" autocomplete="off">
        <input type="hidden" name="act" value="student_account">
        <p><label>Skolēns
          <select name="skolens_id">
            <?php foreach ($without_account as $s): ?>
              <option value="<?= (int)$s[0] ?>"><?= htmlspecialchars($s[1]) ?></option>
            <?php endforeach; ?>
          </select>
        </label></p>
        <p><label>E-pasts <input type="email" name="epasts" required></label></p>
        <p><label>Sākuma parole (vismaz 8 simboli) <input type="text" name="parole" required minlength="8"></label></p>
        <button type="submit">Izveidot kontu</button>
      </form>
    <?php endif; ?>
  </details>

  <h2>Palīdzība ar paroli</h2>
  <details class="fold">
    <summary>Atiestatīt skolotāja vai skolēna paroli</summary>
    <form method="post" autocomplete="off">
      <input type="hidden" name="act" value="reset_password">
      <p><label>Lietotāja e-pasts <input type="email" name="epasts" required></label></p>
      <p><label>Jaunā parole (vismaz 8 simboli) <input type="text" name="parole" required minlength="8"></label></p>
      <button type="submit">Nomainīt paroli</button>
    </form>
  </details>

  <h2>Skolotāji (<?= count($teachers) ?>)</h2>
  <details class="fold">
    <summary>Skolotāju saraksts</summary>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Vārds</th><th>E-pasts</th><th>Konts</th></tr></thead>
        <tbody>
          <?php foreach ($teachers as $t): ?>
            <tr>
              <td class="strong"><?= htmlspecialchars($t[0]) ?></td>
              <td><?= htmlspecialchars($t[1]) ?></td>
              <td><span class="tag <?= (int)$t[2] > 0 ? 'tag-ok' : 'tag-no' ?>"><?= (int)$t[2] > 0 ? 'ir' : 'nav' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>
</body>
</html>