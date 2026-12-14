import tempfile
import unittest
from pathlib import Path

from app.sample import FITUR, buat_data
from app.store import ModelStore
from app.training import MlError, prediksi_batch, train_and_evaluate


def latih(split="80:20", rs=123, data=None, **kw):
    return train_and_evaluate(data or buat_data(60), FITUR, split, rs, **kw)


class TestPelatihan(unittest.TestCase):
    def test_ukuran_split(self):
        r, _ = latih("80:20")
        self.assertEqual((r["jumlah_data_latih"], r["jumlah_data_uji"]), (48, 12))
        r, _ = latih("70:30")
        self.assertEqual((r["jumlah_data_latih"], r["jumlah_data_uji"]), (42, 18))

    def test_dua_model_dan_metrik_konsisten(self):
        r, _ = latih("70:30")
        self.assertEqual({m["nama_model"] for m in r["models"]}, {"mlp", "decision_tree"})
        for m in r["models"]:
            cm = m["confusion_matrix"]
            total = sum(sum(b) for b in cm)
            diag = sum(cm[i][i] for i in range(len(cm)))
            self.assertEqual(total, r["jumlah_data_uji"])
            self.assertEqual(sum(c["support"] for c in m["per_class"]), r["jumlah_data_uji"])
            self.assertAlmostEqual(m["accuracy"], diag / total, places=5)
            for k in ("accuracy", "precision_macro", "recall_macro", "f1_macro"):
                self.assertTrue(0 <= m[k] <= 1)
            self.assertEqual(len(m["salah_klasifikasi"]), total - diag)

    def test_urutan_label_dan_stratified(self):
        r, _ = latih()
        self.assertEqual(r["labels"], ["Layak", "Dipertimbangkan", "Tidak Layak"])
        self.assertTrue(r["stratified"])
        self.assertEqual(sum(r["distribusi_kelas"]["uji"].values()), r["jumlah_data_uji"])

    def test_reproducible_dengan_random_state_sama(self):
        a, _ = latih(rs=7)
        b, _ = latih(rs=7)
        for ma, mb in zip(a["models"], b["models"]):
            self.assertEqual(ma["confusion_matrix"], mb["confusion_matrix"])
            self.assertEqual(ma["accuracy"], mb["accuracy"])

    def test_random_state_menentukan_pembagian_data(self):
        a1, _ = latih(rs=1)
        a2, _ = latih(rs=1)
        b, _ = latih(rs=2)
        self.assertEqual(a1["id_data_uji"], a2["id_data_uji"])
        self.assertNotEqual(sorted(a1["id_data_uji"]), sorted(b["id_data_uji"]))
        self.assertEqual(len(set(a1["id_data_uji"])), a1["jumlah_data_uji"])

    def test_model_terbaik_memiliki_f1_tertinggi(self):
        r, bundle = latih()
        f1 = {m["nama_model"]: m["f1_macro"] for m in r["models"]}
        self.assertEqual(f1[r["best_model"]], max(f1.values()))
        self.assertEqual(bundle["nama_model"], r["best_model"])

    def test_pohon_menyertakan_pentingnya_fitur(self):
        r, _ = latih()
        pohon = next(m for m in r["models"] if m["nama_model"] == "decision_tree")
        self.assertEqual(set(pohon["pentingnya_fitur"]), set(FITUR))
        self.assertAlmostEqual(sum(pohon["pentingnya_fitur"].values()), 1.0, places=3)

    def test_hyperparameter_kustom_dan_tidak_valid(self):
        r, _ = latih(hyperparameters={"mlp": {"hidden_layer_sizes": [6, 4]}, "decision_tree": {"max_depth": 3}})
        mlp = next(m for m in r["models"] if m["nama_model"] == "mlp")
        self.assertEqual(mlp["hyperparameters"]["hidden_layer_sizes"], [6, 4])
        for buruk in ({"mlp": {"hidden_layer_sizes": [0]}}, {"mlp": {"foo": 1}}, {"decision_tree": {"max_depth": 0}}):
            with self.assertRaises(MlError) as c:
                latih(hyperparameters=buruk)
            self.assertEqual(c.exception.code, "hyperparameter_tidak_valid")


class TestValidasiData(unittest.TestCase):
    def galat(self, data, kode, **kw):
        with self.assertRaises(MlError) as c:
            latih(data=data, **kw)
        self.assertEqual(c.exception.code, kode)

    def test_data_kurang(self):
        self.galat(buat_data(10), "data_kurang")

    def test_kelas_tunggal(self):
        d = buat_data(60)
        for r in d: r["label"] = "Layak"
        self.galat(d, "kelas_tunggal")

    def test_kolom_hilang_dan_nilai_tidak_valid(self):
        d = buat_data(60)
        del d[3]["C2"]
        d2 = buat_data(60); d2[5]["C1"] = "abc"
        d3 = buat_data(60)
        for r in d3: del r["C6"]
        self.galat(d3, "kolom_hilang")
        self.galat(d2, "nilai_tidak_valid")

    def test_split_tidak_valid(self):
        with self.assertRaises(MlError):
            train_and_evaluate(buat_data(60), FITUR, "60:40", 1)

    def test_kelas_sangat_kecil_tetap_jalan_dengan_peringatan(self):
        d = buat_data(60)
        for r in d: r["label"] = "Layak" if r["id"] > 1 else "Tidak Layak"   # satu kelas hanya 1 data
        r, _ = latih(data=d)
        self.assertFalse(r["stratified"])
        self.assertTrue(any("stratified" in w for w in r["warnings"]))


class TestPrediksiDanStore(unittest.TestCase):
    def setUp(self):
        _, self.bundle = latih()

    def test_prediksi_batch(self):
        hasil = prediksi_batch(self.bundle, [{f: 5 for f in FITUR}, {f: 1 for f in FITUR}])
        self.assertEqual(len(hasil), 2)
        for h in hasil:
            self.assertIn(h["label"], self.bundle["labels"])
            self.assertAlmostEqual(sum(h["probabilities"].values()), 1.0, places=4)
            self.assertAlmostEqual(h["probability"], max(h["probabilities"].values()), places=6)

    def test_fitur_tidak_cocok(self):
        with self.assertRaises(MlError) as c:
            prediksi_batch(self.bundle, [{"C1": 3}])
        self.assertEqual(c.exception.code, "fitur_tidak_cocok")
        with self.assertRaises(MlError):
            prediksi_batch(self.bundle, [{**{f: 3 for f in FITUR}, "X9": 1}])
        with self.assertRaises(MlError) as c:
            prediksi_batch(self.bundle, [{**{f: 3 for f in FITUR}, "C1": float("nan")}])
        self.assertEqual(c.exception.code, "nilai_tidak_valid")

    def test_store_simpan_muat_dan_model_belum_ada(self):
        with tempfile.TemporaryDirectory() as d:
            s = ModelStore(Path(d) / "m" / "best.joblib")
            with self.assertRaises(MlError) as c:
                s.get()
            self.assertEqual((c.exception.code, c.exception.status), ("model_not_ready", 409))
            s.save(self.bundle)
            baru = ModelStore(Path(d) / "m" / "best.joblib")   # proses lain memuat dari disk
            self.assertTrue(baru.tersedia())
            self.assertEqual(baru.get()["random_state"], 123)


if __name__ == "__main__":
    unittest.main()
