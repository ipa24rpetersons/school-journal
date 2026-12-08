# scripts/uzstadit_paroles.py
# Visiem testa lietotājiem uzstāda paroli "parole123" (saglabā tikai hash).
# Pieslēdzas kā superlietotājs, jo tas ir administrēšanas darbs.

import psycopg
from argon2 import PasswordHasher

ph = PasswordHasher()

with psycopg.connect("postgresql://journal:journal_dev@localhost:5433/journal") as conn:
    hash_ = ph.hash("parole123")
    conn.execute("UPDATE lietotaji SET paroles_hash = %s", (hash_,))
    print("Paroles atjaunotas visiem lietotājiem")