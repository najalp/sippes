#!/usr/bin/env python3
"""Eligibility calculation engine.

Menerima JSON dari stdin (atau argv[1]) dan mengembalikan JSON ke stdout.
Dipanggil oleh PHP melalui proc_open tanpa shell, sehingga aman dari injection.
"""

import json
import sys


def main() -> int:
    raw = sys.stdin.read().strip()
    if not raw and len(sys.argv) > 1:
        raw = sys.argv[1]

    try:
        data = json.loads(raw or "{}")
        nilai_ujian = float(data.get("nilai_ujian", 0))
        nilai_raport = float(data.get("nilai_raport", 0))
        bobot_ujian = float(data.get("bobot_ujian", 0.6))
        bobot_raport = float(data.get("bobot_raport", 0.4))
        threshold = float(data.get("threshold", 70.0))
    except (TypeError, ValueError) as exc:
        print(json.dumps({"error": f"Input tidak valid: {exc}"}))
        return 1

    if not (0 <= nilai_ujian <= 100) or not (0 <= nilai_raport <= 100):
        print(json.dumps({"error": "Nilai harus berada di antara 0 dan 100."}))
        return 1

    total = round((nilai_ujian * bobot_ujian) + (nilai_raport * bobot_raport), 2)
    result = {
        "total_skor": total,
        "status_eligible": total >= threshold,
        "threshold": threshold,
        "bobot_ujian": bobot_ujian,
        "bobot_raport": bobot_raport,
    }
    print(json.dumps(result))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
