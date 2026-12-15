<?php
session_start();
require __DIR__ . '/../app/db.php';

$l = $_SESSION['lietotajs'] ?? null;
if (!$l) {
    header('Location: /?a=pieteikties');
    exit;
}

$msg = null;
$err = null;

$pdo = savienojums($l['skola_id'], $l['loma'], $l['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $current_hash = (string)$pdo->query('SELECT mans_paroles_hash()')->fetchColumn();

    try {
        $pdo->exec('SAVEPOINT ievade');

        if ($act === 'change_password') {
            $old = $_POST['old'] ?? '';
            $new = $_POST['new'] ?? '';
            $again = $_POST['again'] ?? '';
            if (!password_verify($old, $current_hash)) {
                $err = 'Pašreizējā parole nav pareiza';
            } elseif (strlen($new) < 8) {
                $err = 'Jaunajai parolei jābūt vismaz 8 simboliem';
            } elseif ($new !== $again) {
                $err = 'Jaunās paroles nesakrīt';
            } else {
                $st = $pdo->prepare('SELECT mainit_savu_paroli(?)');
                $st->execute([password_hash($new, PASSWORD_DEFAULT)]);
                $msg = 'Parole nomainīta';
            }
        } elseif ($act === 'change_email') {
            $pass = $_POST['pass'] ?? '';
            $email = trim($_POST['epasts'] ?? '');
            if (!password_verify($pass, $current_hash)) {
                $err = 'Parole nav pareiza';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $err = 'E-pasta adrese nav pareiza';
            } else {
                $st = $pdo->prepare('SELECT mainit_savu_epastu(?)');
                $st->execute([$email]);
                $msg = 'E-pasts nomainīts. Turpmāk piesakies ar jauno adresi.';
            }
        }

        $pdo->exec('RELEASE SAVEPOINT ievade');
    } catch (PDOException $e) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ievade');
        $err = $e->getCode() === '23505' ? 'Šāds e-pasts jau tiek izmantots' : 'Neizdevās saglabāt';
    }
}

$st = $pdo->prepare('SELECT epasts FROM lietotaji WHERE id = ?');
$st->execute([$l['id']]);
$email_now = (string)$st->fetchColumn();
$pdo->commit();
?>
<!DOCTYPE html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mans konts</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <?php require __DIR__ . '/../app/nav.php'; ?>

  <div class="page-head">
    <h1>Mans konts</h1>
  </div>

  <?php if ($msg): ?><p style="color:green"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p style="color:red"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <p>E-pasts: <b><?= htmlspecialchars($email_now) ?></b><br>
     Tiesības: <b><?= htmlspecialchars(loma_nosaukums($l['loma'])) ?></b></p>

  <div class="two-col">
    <div>
      <h2>Mainīt paroli</h2>
      <form method="post" autocomplete="off">
        <input type="hidden" name="act" value="change_password">
        <p><label>Pašreizējā parole <input type="password" name="old" required></label></p>
        <p><label>Jaunā parole (vismaz 8 simboli) <input type="password" name="new" required minlength="8"></label></p>
        <p><label>Jaunā parole vēlreiz <input type="password" name="again" required minlength="8"></label></p>
        <button type="submit">Nomainīt paroli</button>
      </form>
    </div>

    <div>
      <h2>Mainīt e-pastu</h2>
      <form method="post" autocomplete="off">
        <input type="hidden" name="act" value="change_email">
        <p><label>Jaunais e-pasts <input type="email" name="epasts" required></label></p>
        <p><label>Parole (apstiprināšanai) <input type="password" name="pass" required></label></p>
        <button type="submit">Nomainīt e-pastu</button>
      </form>
    </div>
  </div>
</body>
</html>