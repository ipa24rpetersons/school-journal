# scripts/tests_db.py
from argon2 import PasswordHasher
from app.db import savienojums

ph = PasswordHasher()

# 1. Pieteikšanās: atrodam lietotāju un pārbaudām paroli
with savienojums() as conn:
    rinda = conn.execute("SELECT * FROM atrast_lietotaju(%s)", ("admin1@skola.lv",)).fetchone()
print("Atrasts:", rinda[0], "skola", rinda[1], "loma", rinda[3])
ph.verify(rinda[2], "parole123")   # ja parole nepareiza, būs kļūda
print("Parole pareiza ✅")

# 2. Administrators 1. skolā redz visas atzīmes
with savienojums(skola_id=1, loma="administrators", lietotajs_id=rinda[0]) as conn:
    print("Atzīmes 1. skolā:", conn.execute("SELECT count(*) FROM atzimes").fetchone()[0])

# 3. Bez skolas nav redzams nekas
with savienojums() as conn:
    print("Atzīmes bez skolas:", conn.execute("SELECT count(*) FROM atzimes").fetchone()[0])