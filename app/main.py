"""FastAPI service: pelatihan, evaluasi, dan prediksi kelayakan beasiswa.
Jalankan: uvicorn app.main:app --host 127.0.0.1 --port 8001
"""
import hmac
import logging
import threading
from typing import Any, Literal

from fastapi import Depends, FastAPI, Header, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field, field_validator

from .config import settings
from .store import ModelStore
from .training import MlError, info_model, prediksi_batch, train_and_evaluate

log = logging.getLogger("ml_service")
app = FastAPI(title="SPK Beasiswa - ML Service", version="1.0.0")
store = ModelStore(settings.model_path)
_train_lock = threading.Lock()  # satu pelatihan pada satu waktu


# ------------------------------------------------------------------ auth & error
def require_key(x_api_key: str | None = Header(default=None)) -> None:
    kunci = settings.api_key
    if not kunci:
        raise MlError("server_misconfigured", "ML_API_KEY belum diatur pada server ML.", 503)
    if not x_api_key or not hmac.compare_digest(x_api_key.encode(), kunci.encode()):
        raise MlError("unauthorized", "API key tidak valid.", 401)


@app.exception_handler(MlError)
async def handle_ml_error(_: Request, e: MlError):
    body: dict[str, Any] = {"error": e.code, "message": e.message}
    if e.details is not None:
        body["details"] = e.details
    return JSONResponse(status_code=e.status, content=body)


@app.exception_handler(RequestValidationError)
async def handle_validation(_: Request, e: RequestValidationError):
    detail = [{"lokasi": ".".join(str(x) for x in err["loc"] if x != "body"), "pesan": err["msg"]} for err in e.errors()]
    return JSONResponse(status_code=422, content={"error": "validation_error", "message": "Payload tidak valid.", "details": detail})


@app.exception_handler(Exception)
async def handle_unexpected(_: Request, e: Exception):
    log.exception("Kesalahan tak terduga")
    return JSONResponse(status_code=500, content={"error": "internal_error", "message": "Terjadi kesalahan pada server ML."})


# ------------------------------------------------------------------ skema
class HyperParams(BaseModel):
    mlp: dict[str, Any] | None = None
    decision_tree: dict[str, Any] | None = None


class TrainRequest(BaseModel):
    features: list[str] = Field(min_length=1, max_length=20)
    split_ratio: Literal["70:30", "80:20"]
    random_state: int = Field(ge=0, le=2**31 - 1)
    records: list[dict[str, Any]]
    deploy: bool = True  # simpan model terbaik untuk /predict
    hyperparameters: HyperParams | None = None

    @field_validator("features")
    @classmethod
    def fitur_valid(cls, v: list[str]) -> list[str]:
        if len(set(v)) != len(v):
            raise ValueError("nama fitur tidak boleh ganda")
        if "label" in v or "id" in v:
            raise ValueError("'label' dan 'id' tidak boleh menjadi fitur")
        return v


class PredictRequest(BaseModel):
    values: dict[str, float]


class BatchItem(BaseModel):
    id: int | str
    values: dict[str, float]


class BatchRequest(BaseModel):
    items: list[BatchItem] = Field(min_length=1, max_length=1000)


# ------------------------------------------------------------------ endpoint
@app.get("/health")
def health():
    """Tanpa autentikasi (untuk indikator status di dashboard Laravel); tidak membocorkan detail."""
    return {"status": "ok", "model_loaded": store.tersedia()}


@app.get("/model", dependencies=[Depends(require_key)])
def model_aktif():
    return info_model(store.get())


@app.post("/train", dependencies=[Depends(require_key)])
def train(req: TrainRequest):
    with _train_lock:
        hasil, bundle = train_and_evaluate(
            req.records, req.features, req.split_ratio, req.random_state,
            req.hyperparameters.model_dump() if req.hyperparameters else None,
            settings.min_records, settings.max_records,
        )
        hasil["deployed"] = False
        if req.deploy:
            store.save(bundle)
            hasil["deployed"] = True
    return hasil


@app.post("/predict", dependencies=[Depends(require_key)])
def predict(req: PredictRequest):
    bundle = store.get()
    hasil = prediksi_batch(bundle, [req.values])[0]
    return hasil | {"model": bundle["nama_model"], "trained_at": bundle["trained_at"]}


@app.post("/predict/batch", dependencies=[Depends(require_key)])
def predict_batch(req: BatchRequest):
    bundle = store.get()
    hasil = prediksi_batch(bundle, [it.values for it in req.items])
    return {"model": bundle["nama_model"], "trained_at": bundle["trained_at"],
            "results": [{"id": it.id} | h for it, h in zip(req.items, hasil)]}
