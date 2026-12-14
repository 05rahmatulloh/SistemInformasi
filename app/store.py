import os
import threading
from pathlib import Path

import joblib

from .training import MlError


class ModelStore:
    """Menyimpan model terbaik di disk (joblib). Aman untuk beberapa worker: file dimuat ulang bila berubah.
    Catatan keamanan: joblib/pickle hanya boleh memuat file yang dibuat layanan ini sendiri."""

    def __init__(self, path: Path | str):
        self.path = Path(path)
        self._lock = threading.RLock()
        self._bundle: dict | None = None
        self._mtime: float | None = None

    def save(self, bundle: dict) -> None:
        with self._lock:
            self.path.parent.mkdir(parents=True, exist_ok=True)
            tmp = self.path.with_suffix(".tmp")
            joblib.dump(bundle, tmp)
            os.replace(tmp, self.path)  # atomik: pembaca tidak pernah melihat file setengah jadi
            self._bundle, self._mtime = bundle, self.path.stat().st_mtime

    def get(self) -> dict:
        with self._lock:
            if self.path.exists():
                mtime = self.path.stat().st_mtime
                if self._bundle is None or mtime != self._mtime:
                    self._bundle, self._mtime = joblib.load(self.path), mtime
            if self._bundle is None:
                raise MlError("model_not_ready", "Model belum dilatih. Jalankan pelatihan terlebih dahulu.", 409)
            return self._bundle

    def tersedia(self) -> bool:
        try:
            self.get()
            return True
        except MlError:
            return False
