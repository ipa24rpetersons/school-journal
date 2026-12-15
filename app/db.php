<?php

function loma_nosaukums(string $loma): string
{
    $nosaukumi = [
        'administrators' => 'administrators',
        'skolotajs'      => 'skolotājs',
        'skolens'        => 'skolēns',
        'vecaks'         => 'vecāks',
    ];
    return $nosaukumi[$loma] ?? $loma;
}

function savienojums(?int $skola_id = null, ?string $loma = null, ?int $lietotajs_id = null): PDO
{
    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '5433';
    $name = getenv('DB_NAME') ?: 'journal';
    $user = getenv('DB_USER') ?: 'lietotne';
    $pass = getenv('DB_PASS') ?: 'lietotne_dev';
    $ssl  = getenv('DB_SSLMODE') ?: 'prefer';

    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$name;sslmode=$ssl",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT set_config(?, ?, true)");
    if ($skola_id !== null)     $st->execute(['app.skola_id', (string)$skola_id]);
    if ($loma !== null)         $st->execute(['app.loma', $loma]);
    if ($lietotajs_id !== null) $st->execute(['app.lietotajs_id', (string)$lietotajs_id]);

    return $pdo;
}