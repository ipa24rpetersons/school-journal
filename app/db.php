<?php
// app/db.php
// Pieslēgšanās datubāzei kā lietotājam "lietotne" (nevis superlietotājs),
// lai Row-Level Security vienmēr darbotos.

function savienojums(?int $skola_id = null, ?string $loma = null, ?int $lietotajs_id = null): PDO
{
    // Ports 5433, jo 5432 Codespace jau ir aizņemts
    $pdo = new PDO(
        'pgsql:host=localhost;port=5433;dbname=journal',
        'lietotne',
        'lietotne_dev',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // set_config(..., true) darbojas tikai šīs transakcijas laikā,
    // tāpēc iestatījums nepaliek "pieķēries" nākamajam lietotājam.
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT set_config(?, ?, true)");
    if ($skola_id !== null)     $st->execute(['app.skola_id', (string)$skola_id]);
    if ($loma !== null)         $st->execute(['app.loma', $loma]);
    if ($lietotajs_id !== null) $st->execute(['app.lietotajs_id', (string)$lietotajs_id]);

    return $pdo;   // beigās jāizsauc $pdo->commit();
}