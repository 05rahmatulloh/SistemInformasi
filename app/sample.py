"""Data SINTETIS hanya untuk uji coba layanan (smoke test / unit test). BUKAN data untuk laporan."""
from math import ceil

import numpy as np

FITUR = ["C1", "C2", "C3", "C4", "C5", "C6"]
BOBOT = [0.30, 0.25, 0.15, 0.15, 0.10, 0.05]
JENIS = ["benefit", "cost", "benefit", "benefit", "benefit", "cost"]


def hitung_v(X: np.ndarray) -> np.ndarray:
    """Weighted Product yang sama dengan WpService di Laravel."""
    W = np.array(BOBOT) / sum(BOBOT)
    pangkat = np.where(np.array(JENIS) == "cost", -W, W)
    S = np.prod(X ** pangkat, axis=1)
    return S / S.sum()


def buat_data(n: int = 60, seed: int = 42, persen_layak: int = 30, persen_dipertimbangkan: int = 30) -> list[dict]:
    rng = np.random.default_rng(seed)
    X = rng.integers(1, 6, size=(n, len(FITUR))).astype(float)
    V = hitung_v(X)
    urut = np.argsort(-V, kind="stable")
    k1 = ceil(n * persen_layak / 100)
    k2 = ceil(n * (persen_layak + persen_dipertimbangkan) / 100)
    label = np.empty(n, dtype=object)
    label[urut[:k1]] = "Layak"
    label[urut[k1:k2]] = "Dipertimbangkan"
    label[urut[k2:]] = "Tidak Layak"
    return [{"id": i + 1, **{f: int(X[i, j]) for j, f in enumerate(FITUR)}, "label": str(label[i])} for i in range(n)]
