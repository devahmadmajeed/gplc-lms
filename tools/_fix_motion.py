import pathlib

bad_open = "<" + "motion "
bad_close = "</" + "motion>"
good_open = "<div "
good_close = "</motion>"
good_close = "</div>"

for p in pathlib.Path(r"d:\LMS\LMS-App\resources\views").rglob("*.blade.php"):
    t = p.read_text(encoding="utf-8", errors="ignore")
    t2 = t.replace(bad_open, good_open).replace(bad_close, good_close)
    if t2 != t:
        p.write_text(t2, encoding="utf-8")
        print(p)
