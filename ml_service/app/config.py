import os
from pathlib import Path

try:
    from dotenv import load_dotenv
    load_dotenv()
except ImportError:  # .env bersifat opsional
    pass


class Settings:
    """Dibaca saat import; atribut boleh diubah saat pengujian."""
    def __init__(self) -> None:
        self.api_key: str = os.getenv("ML_API_KEY", "")
        self.model_path: Path = Path(os.getenv("ML_MODEL_PATH", "models/best_model.joblib"))
        self.min_records: int = int(os.getenv("ML_MIN_RECORDS", "60"))
        self.max_records: int = int(os.getenv("ML_MAX_RECORDS", "5000"))


settings = Settings()
