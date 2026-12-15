"""Butuh: pip install fastapi httpx (sudah ada di requirements.txt)."""
import tempfile
import unittest
from pathlib import Path

try:
    from fastapi.testclient import TestClient
except ImportError:  # pragma: no cover
    TestClient = None

from app.sample import FITUR, buat_data


@unittest.skipIf(TestClient is None, "fastapi/httpx belum terpasang")
class TestApi(unittest.TestCase):
    KEY = {"X-API-Key": "kunci-uji"}

    def setUp(self):
        from app import main
        from app.store import ModelStore
        self._tmp = tempfile.TemporaryDirectory()
        main.settings.api_key = "kunci-uji"
        main.settings.min_records = 60
        main.store = ModelStore(Path(self._tmp.name) / "best.joblib")
        self.client = TestClient(main.app, raise_server_exceptions=False)

    def tearDown(self):
        self._tmp.cleanup()

    def payload(self, **o):
        return {"features": FITUR, "split_ratio": "80:20", "random_state": 123, "records": buat_data(60), **o}

    def test_health_terbuka_tanpa_kunci(self):
        r = self.client.get("/health")
        self.assertEqual(r.status_code, 200)
        self.assertEqual(r.json(), {"status": "ok", "model_loaded": False})

    def test_tanpa_atau_salah_kunci_ditolak(self):
        self.assertEqual(self.client.post("/train", json=self.payload()).status_code, 401)
        self.assertEqual(self.client.post("/train", json=self.payload(), headers={"X-API-Key": "salah"}).json()["error"], "unauthorized")

    def test_predict_sebelum_train_409(self):
        r = self.client.post("/predict", json={"values": {f: 3 for f in FITUR}}, headers=self.KEY)
        self.assertEqual((r.status_code, r.json()["error"]), (409, "model_not_ready"))

    def test_train_lalu_predict(self):
        r = self.client.post("/train", json=self.payload(), headers=self.KEY)
        self.assertEqual(r.status_code, 200, r.text)
        j = r.json()
        self.assertTrue(j["deployed"])
        self.assertEqual(len(j["models"]), 2)
        self.assertTrue(self.client.get("/health").json()["model_loaded"])

        p = self.client.post("/predict", json={"values": {f: 5 for f in FITUR}}, headers=self.KEY).json()
        self.assertIn(p["label"], j["labels"])

        b = self.client.post("/predict/batch", headers=self.KEY, json={"items": [
            {"id": "a", "values": {f: 5 for f in FITUR}}, {"id": 2, "values": {f: 1 for f in FITUR}}]}).json()
        self.assertEqual([x["id"] for x in b["results"]], ["a", 2])

    def test_deploy_false_tidak_menyimpan_model(self):
        r = self.client.post("/train", json=self.payload(deploy=False), headers=self.KEY).json()
        self.assertFalse(r["deployed"])
        self.assertFalse(self.client.get("/health").json()["model_loaded"])

    def test_error_validasi_dan_data_kurang(self):
        r = self.client.post("/train", json=self.payload(split_ratio="60:40"), headers=self.KEY)
        self.assertEqual((r.status_code, r.json()["error"]), (422, "validation_error"))
        r = self.client.post("/train", json=self.payload(records=buat_data(10)), headers=self.KEY)
        self.assertEqual(r.json()["error"], "data_kurang")

    def test_fitur_tidak_cocok_pada_predict(self):
        self.client.post("/train", json=self.payload(), headers=self.KEY)
        r = self.client.post("/predict", json={"values": {"C1": 3}}, headers=self.KEY)
        self.assertEqual((r.status_code, r.json()["error"]), (422, "fitur_tidak_cocok"))


if __name__ == "__main__":
    unittest.main()
