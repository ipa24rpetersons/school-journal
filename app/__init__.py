# app/db.py
# Pieslēgšanās datubāzei kā lietotāja "lietotne" (nevis superlietotājs),
# lai Row-Level Security vienmēr darbotos.

import os
from contextlib import contextmanager
import psycopg

# Ports 5433, jo 5432 Codespace jau ir aizņemts
DB_URL = os.getenv(
    "DATABASE_URL",
    "postgresql://lietotne:lietotne_dev@localhost:5433/journal",
)


@contextmanager
def savienojums(skola_id=None, loma=None, lietotajs_id=None):
    """Atver savienojumu un uzstāda, kas šobrīd ir pieteicies.

    Šīs vērtības nolasa RLS politikas datubāzē.
    set_config(..., true) nozīmē, ka iestatījums darbojas tikai
    šajā transakcijā, tāpēc nākamais pieprasījums nesaņems svešus datus.
    Ja viss izdodas, notiek COMMIT, ja ir kļūda, ROLLBACK.
    """
    with psycopg.connect(DB_URL) as conn:
        if skola_id is not None:
            conn.execute("SELECT set_config('app.skola_id', %s, true)", (str(skola_id),))
        if loma is not None:
            conn.execute("SELECT set_config('app.loma', %s, true)", (loma,))
        if lietotajs_id is not None:
            conn.execute("SELECT set_config('app.lietotajs_id', %s, true)", (str(lietotajs_id),))
        yield conn