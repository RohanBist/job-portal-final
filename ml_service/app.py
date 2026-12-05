from flask import Flask, request

app = Flask(__name__)

@app.get("/health")
def health():
    return {"status": "ok"}

@app.post("/predict")
def predict():
    f = request.files.get("resume")
    if f is None:
        return {"error": "No file received"}, 400
    ext = f.filename.rsplit(".", 1)[-1].lower()
    if ext not in ("pdf", "docx"):
        return {"error": "Unsupported file type"}, 400
    # FAKE OUTPUT, ONLY FOR TESTING THE PHP CONNECTION
    return {"category": "STUB", "confidence": 0.5,
            "model_name": "stub", "inference_ms": 1}