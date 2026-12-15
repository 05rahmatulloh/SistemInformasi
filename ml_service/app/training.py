"""Pelatihan, evaluasi, dan prediksi. Tanpa ketergantungan FastAPI agar mudah diuji."""
from __future__ import annotations

import math
import warnings
from collections import Counter
from datetime import datetime, timezone
from typing import Any

import numpy as np
import pandas as pd
import sklearn
from sklearn.exceptions import ConvergenceWarning
from sklearn.metrics import confusion_matrix, precision_recall_fscore_support
from sklearn.model_selection import train_test_split
from sklearn.neural_network import MLPClassifier
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.tree import DecisionTreeClassifier

SPLITS = {"70:30": 0.30, "80:20": 0.20}
URUTAN_LABEL = ["Layak", "Dipertimbangkan", "Tidak Layak"]
MAKS_SALAH = 50


class MlError(Exception):
    def __init__(self, code: str, message: str, status: int = 422, details: Any = None):
        super().__init__(message)
        self.code, self.message, self.status, self.details = code, message, status, details


def r6(v: float) -> float:
    return round(float(v), 6)


def urutkan_label(labels) -> list[str]:
    ada = set(labels)
    return [l for l in URUTAN_LABEL if l in ada] + sorted(l for l in ada if l not in URUTAN_LABEL)


# ------------------------------------------------------------------ hyperparameter
def gabung_hyperparameter(hp: dict | None) -> dict:
    mlp = {"hidden_layer_sizes": [10], "max_iter": 2000, "learning_rate_init": 0.01}
    tree = {"criterion": "gini", "max_depth": 5}
    hp = hp or {}
    for nama, dasar in (("mlp", mlp), ("decision_tree", tree)):
        ubah = hp.get(nama) or {}
        tak_dikenal = set(ubah) - set(dasar)
        if tak_dikenal:
            raise MlError("hyperparameter_tidak_valid", f"Parameter {nama} tidak dikenal: {', '.join(sorted(tak_dikenal))}.")
        dasar.update(ubah)

    h = mlp["hidden_layer_sizes"]
    if not (isinstance(h, list) and 1 <= len(h) <= 3 and all(isinstance(i, int) and not isinstance(i, bool) and 1 <= i <= 256 for i in h)):
        raise MlError("hyperparameter_tidak_valid", "hidden_layer_sizes harus 1-3 bilangan bulat antara 1 dan 256.")
    if not (isinstance(mlp["max_iter"], int) and 50 <= mlp["max_iter"] <= 10000):
        raise MlError("hyperparameter_tidak_valid", "max_iter harus bilangan bulat 50-10000.")
    lr = mlp["learning_rate_init"]
    if not (isinstance(lr, (int, float)) and not isinstance(lr, bool) and 1e-5 <= lr <= 1):
        raise MlError("hyperparameter_tidak_valid", "learning_rate_init harus antara 0.00001 dan 1.")
    if tree["criterion"] not in ("gini", "entropy", "log_loss"):
        raise MlError("hyperparameter_tidak_valid", "criterion harus gini, entropy, atau log_loss.")
    d = tree["max_depth"]
    if d is not None and not (isinstance(d, int) and not isinstance(d, bool) and 1 <= d <= 30):
        raise MlError("hyperparameter_tidak_valid", "max_depth harus null atau bilangan bulat 1-30.")
    return {"mlp": mlp, "decision_tree": tree}


def bangun_model(nama: str, hp: dict, random_state: int):
    if nama == "mlp":
        p = hp["mlp"]
        return Pipeline([
            ("scaler", StandardScaler()),  # di-fit hanya pada data latih
            ("mlp", MLPClassifier(hidden_layer_sizes=tuple(p["hidden_layer_sizes"]), activation="logistic",
                                  solver="adam", learning_rate_init=p["learning_rate_init"],
                                  max_iter=p["max_iter"], random_state=random_state)),
        ])
    p = hp["decision_tree"]
    return DecisionTreeClassifier(criterion=p["criterion"], max_depth=p["max_depth"], random_state=random_state)


# ------------------------------------------------------------------ data
def siapkan_dataset(records: list[dict], features: list[str], min_records: int, max_records: int):
    if len(records) < min_records:
        raise MlError("data_kurang", f"Data latih minimal {min_records} baris, diterima {len(records)}.")
    if len(records) > max_records:
        raise MlError("data_terlalu_banyak", f"Data latih maksimal {max_records} baris, diterima {len(records)}.")

    df = pd.DataFrame(records)
    hilang = [c for c in [*features, "label"] if c not in df.columns]
    if hilang:
        raise MlError("kolom_hilang", f"Kolom tidak ditemukan pada data: {', '.join(hilang)}.")

    X = df[features].apply(pd.to_numeric, errors="coerce").to_numpy(dtype=float)
    rusak = np.where(~np.isfinite(X).all(axis=1))[0]
    if len(rusak):
        contoh = ", ".join(str(i + 1) for i in rusak[:10])
        raise MlError("nilai_tidak_valid", f"{len(rusak)} baris memiliki nilai fitur kosong/bukan angka (baris: {contoh}).")

    if df["label"].isna().any() or (df["label"].astype(str).str.strip() == "").any():
        raise MlError("label_kosong", "Ada baris tanpa label.")
    y = df["label"].astype(str).str.strip().to_numpy()

    if len(set(y)) < 2:
        raise MlError("kelas_tunggal", "Data hanya memiliki satu kelas; minimal 2 kelas diperlukan untuk klasifikasi.")

    ids = [r.get("id", i + 1) for i, r in enumerate(records)]
    return X, y, ids


def bagi_data(y: np.ndarray, test_size: float, random_state: int):
    n = len(y)
    n_test = math.ceil(round(n * test_size, 9))  # integer eksplisit: hasil identik di semua versi sklearn
    counts = Counter(y.tolist())
    stratified = min(counts.values()) >= 2 and n_test >= len(counts) and (n - n_test) >= len(counts)
    kw: dict[str, Any] = {"test_size": n_test, "random_state": random_state}
    if stratified:
        kw["stratify"] = y
    tr, te = train_test_split(np.arange(n), **kw)
    return tr, te, stratified


# ------------------------------------------------------------------ evaluasi
def evaluasi(model, X_te, y_te, labels, ids_te, features) -> dict:
    y_pred = model.predict(X_te)
    proba = model.predict_proba(X_te)
    classes = list(model.classes_)

    cm = confusion_matrix(y_te, y_pred, labels=labels)
    p, r, f, s = precision_recall_fscore_support(y_te, y_pred, labels=labels, zero_division=0)
    ada = s > 0  # rata-rata makro hanya atas kelas yang ada di data uji
    per_kelas = [{"label": l, "precision": r6(p[i]), "recall": r6(r[i]), "f1_score": r6(f[i]), "support": int(s[i])}
                 for i, l in enumerate(labels)]

    salah = []
    for i in np.where(y_te != y_pred)[0]:
        salah.append({"id": ids_te[i], "aktual": str(y_te[i]), "prediksi": str(y_pred[i]),
                      "keyakinan": r6(proba[i, classes.index(y_pred[i])])})
    salah.sort(key=lambda d: -d["keyakinan"])  # paling yakin tetapi salah = paling sulit

    return {
        "accuracy": r6((y_te == y_pred).mean()),
        "precision_macro": r6(p[ada].mean()), "recall_macro": r6(r[ada].mean()), "f1_macro": r6(f[ada].mean()),
        "labels": labels,
        "confusion_matrix": cm.tolist(),   # baris = kelas aktual, kolom = prediksi, urutan sesuai "labels"
        "per_class": per_kelas,
        "salah_klasifikasi": salah[:MAKS_SALAH],
    }


def pilih_terbaik(hasil_model: list[dict]) -> str:
    # f1 makro, lalu akurasi; seri -> pohon keputusan (lebih sederhana dan dapat ditelusuri)
    return max(hasil_model, key=lambda m: (m["f1_macro"], m["accuracy"], m["nama_model"] == "decision_tree"))["nama_model"]


def train_and_evaluate(records, features, split_ratio, random_state, hyperparameters=None,
                       min_records=60, max_records=5000):
    if split_ratio not in SPLITS:
        raise MlError("split_tidak_valid", "split_ratio harus 70:30 atau 80:20.")
    hp = gabung_hyperparameter(hyperparameters)
    X, y, ids = siapkan_dataset(records, features, min_records, max_records)
    labels = urutkan_label(set(y.tolist()))

    tr, te, stratified = bagi_data(y, SPLITS[split_ratio], random_state)
    X_tr, X_te, y_tr, y_te = X[tr], X[te], y[tr], y[te]
    ids_te = [ids[i] for i in te]

    peringatan: list[str] = []
    if not stratified:
        peringatan.append("Pembagian data tidak stratified (ada kelas dengan < 2 data atau data uji terlalu kecil).")

    hasil_model, model_terlatih = [], {}
    for nama in ("mlp", "decision_tree"):
        model = bangun_model(nama, hp, random_state)
        with warnings.catch_warnings(record=True) as w:
            warnings.simplefilter("always")
            model.fit(X_tr, y_tr)
        if any(issubclass(x.category, ConvergenceWarning) for x in w):
            peringatan.append(f"MLP belum konvergen dalam max_iter={hp['mlp']['max_iter']}; naikkan max_iter atau learning_rate_init.")
        h = evaluasi(model, X_te, y_te, labels, ids_te, features)
        h["nama_model"] = nama
        h["hyperparameters"] = hp[nama] | {"random_state": random_state}
        if nama == "decision_tree":
            h["pentingnya_fitur"] = {f: r6(v) for f, v in zip(features, model.feature_importances_)}
        hasil_model.append(h)
        model_terlatih[nama] = model

    terbaik = pilih_terbaik(hasil_model)
    info = next(m for m in hasil_model if m["nama_model"] == terbaik)
    bundle = {
        "nama_model": terbaik, "model": model_terlatih[terbaik], "features": list(features), "labels": labels,
        "trained_at": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "split_ratio": split_ratio, "random_state": random_state,
        "n_train": int(len(tr)), "n_test": int(len(te)),
        "accuracy": info["accuracy"], "f1_macro": info["f1_macro"], "sklearn_version": sklearn.__version__,
    }
    respons = {
        "split_ratio": split_ratio, "random_state": random_state, "stratified": stratified,
        "jumlah_data": int(len(y)), "jumlah_data_latih": int(len(tr)), "jumlah_data_uji": int(len(te)),
        "distribusi_kelas": {"latih": dict(Counter(y_tr.tolist())), "uji": dict(Counter(y_te.tolist()))},
        "id_data_uji": ids_te,
        "labels": labels, "models": hasil_model, "best_model": terbaik, "warnings": peringatan,
    }
    return respons, bundle


# ------------------------------------------------------------------ prediksi
def info_model(bundle: dict) -> dict:
    return {k: bundle[k] for k in ("nama_model", "split_ratio", "random_state", "trained_at", "n_train", "n_test",
                                   "accuracy", "f1_macro", "features", "labels")}


def prediksi_batch(bundle: dict, daftar_nilai: list[dict]) -> list[dict]:
    fitur = bundle["features"]
    baris = []
    for i, nilai in enumerate(daftar_nilai):
        hilang = [f for f in fitur if f not in nilai]
        lebih = [k for k in nilai if k not in fitur]
        if hilang or lebih:
            msg = f"Data ke-{i + 1}: "
            if hilang: msg += f"fitur kurang ({', '.join(hilang)}). "
            if lebih: msg += f"fitur tidak dikenal ({', '.join(lebih)}). "
            raise MlError("fitur_tidak_cocok", msg.strip() + f" Fitur model: {', '.join(fitur)}.")
        try:
            vektor = [float(nilai[f]) for f in fitur]
        except (TypeError, ValueError):
            raise MlError("nilai_tidak_valid", f"Data ke-{i + 1}: nilai fitur harus berupa angka.")
        if not all(math.isfinite(v) for v in vektor):
            raise MlError("nilai_tidak_valid", f"Data ke-{i + 1}: nilai fitur harus berupa angka terhingga.")
        baris.append(vektor)

    model = bundle["model"]
    proba = model.predict_proba(np.array(baris, dtype=float))
    kelas = list(model.classes_)
    hasil = []
    for p in proba:
        k = int(np.argmax(p))
        hasil.append({"label": str(kelas[k]), "probability": r6(p[k]),
                      "probabilities": {str(c): r6(v) for c, v in zip(kelas, p)}})
    return hasil
