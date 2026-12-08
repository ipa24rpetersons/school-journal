<?php
// Visiem testa lietotājiem uzstāda paroli "parole123" (glabā tikai hash).
$pdo = new PDO('pgsql:host=localhost;port=5433;dbname=journal', 'journal', 'journal_dev',
               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$hash = password_hash('parole123', PASSWORD_ARGON2ID);
$pdo->prepare("UPDATE lietotaji SET paroles_hash = ?")->execute([$hash]);
echo "Paroles atjaunotas\n";