cat > app/nav.php <<'EOF'
<p>Tiesības: <b><?= htmlspecialchars(loma_nosaukums($l['loma'])) ?></b> <span class="sep">/</span> <?= (int)$l['skola_id'] ?>. skola <span class="sep">/</span> <a href="/?a=atzimes">Atzīmes</a> <a href="/absences.php">Kavējumi</a> <a href="/timetable.php">Stundu saraksts</a><?php if ($l['loma'] === 'administrators'): ?> <a href="/admin.php">Administrēšana</a><?php endif; ?> <a href="/?a=iziet">Iziet</a></p>
EOF
ls -l app/