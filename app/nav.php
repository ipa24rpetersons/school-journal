<?php
$page = basename($_SERVER['SCRIPT_NAME']);
$links = [
    ['/?a=atzimes', 'Atzīmes', ['index.php', 'grade_add.php']],
    ['/absences.php', 'Kavējumi', ['absences.php']],
    ['/timetable.php', 'Stundu saraksts', ['timetable.php']],
];
if ($l['loma'] === 'administrators') {
    $links[] = ['/admin.php', 'Administrēšana', ['admin.php']];
}
?>
<header class="topbar">
  <div class="topbar-main">
    <a class="brand" href="/?a=atzimes">Elektroniskais žurnāls</a>
    <div class="userbox">
      <span class="who"><?= (int)$l['skola_id'] ?>. skola · <?= htmlspecialchars(loma_nosaukums($l['loma'])) ?></span>
      <a href="/account.php"<?= $page === 'account.php' ? ' aria-current="page"' : '' ?>>Mans konts</a>
      <a href="/?a=iziet">Iziet</a>
    </div>
  </div>
  <nav class="tabs" aria-label="Galvenā izvēlne">
    <?php foreach ($links as $lk): ?>
      <?php $on = in_array($page, $lk[2], true); ?>
      <a href="<?= htmlspecialchars($lk[0]) ?>"<?= $on ? ' class="on" aria-current="page"' : '' ?>><?= htmlspecialchars($lk[1]) ?></a>
    <?php endforeach; ?>
  </nav>
</header>