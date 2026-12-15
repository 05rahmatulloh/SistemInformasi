"""Membuat sample_train.json (data SINTETIS) untuk mencoba layanan dengan curl sebelum Tahap 7.
Jalankan dari folder ml_service:  python -m scripts.buat_contoh_data"""
import json
from pathlib import Path

from app.sample import FITUR, buat_data

payload = {"features": FITUR, "split_ratio": "80:20", "random_state": 123, "records": buat_data(60, seed=42)}
Path("sample_train.json").write_text(json.dumps(payload, indent=2))
print("sample_train.json dibuat (60 baris sintetis; jangan dipakai untuk laporan).")
