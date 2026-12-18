import hashlib
import io
import json
import time
from pathlib import Path

import joblib
from flask import Flask, jsonify, request

from preprocess import clean_text

BASE = Path(__file__).parent
MODEL_DIR = BASE / "models"
VECTORIZER_PATH = MODEL_DIR / "tfidf_vectorizer.joblib"
CLASSIFIER_PATH = MODEL_DIR / "classifier.joblib"


def file_version(*paths) -> str:
    """Short fingerprint of the model files; changes whenever they are retrained."""
    digest = hashlib.sha256()
    for path in paths:
        with open(path, "rb") as f:
            for chunk in iter(lambda: f.read(1024 * 1024), b""):
                digest.update(chunk)
    return digest.hexdigest()[:12]


vectorizer = joblib.load(VECTORIZER_PATH)
classifier = joblib.load(CLASSIFIER_PATH)
with open(MODEL_DIR / "model_info.json") as f:
    MODEL_INFO = json.load(f)
MODEL_NAME = MODEL_INFO["model_name"]
MODEL_VERSION = file_version(VECTORIZER_PATH, CLASSIFIER_PATH)

ALLOWED_EXTENSIONS = {"pdf", "docx"}
MIN_WORDS = 20  # fewer cleaned words than this = no usable text
# Match-level cutoffs, chosen from confidence_analysis.py on held-out data.
# Re-run that script and update these if the model is ever retrained.
HIGH_MARGIN = 0.30
MEDIUM_MARGIN = 0.10


def match_level(margin: float) -> str:
    if margin >= HIGH_MARGIN:
        return "High"
    if margin >= MEDIUM_MARGIN:
        return "Medium"
    return "Low"


app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 3 * 1024 * 1024  # PHP already limits CVs to 2 MB


def extract_pdf(data: bytes) -> str:
    import pdfplumber
    pages = []
    with pdfplumber.open(io.BytesIO(data)) as pdf:
        for page in pdf.pages:
            pages.append(page.extract_text() or "")
    return "\n".join(pages)


def extract_docx(data: bytes) -> str:
    import docx
    document = docx.Document(io.BytesIO(data))
    parts = [p.text for p in document.paragraphs]
    for table in document.tables:  # many CV templates use tables
        for row in table.rows:
            for cell in row.cells:
                parts.append(cell.text)
    return "\n".join(parts)


@app.get("/health")
def health():
    return jsonify(status="ok", model_name=MODEL_NAME, model_version=MODEL_VERSION)


@app.post("/predict")
def predict():
    file = request.files.get("resume")
    if file is None or not file.filename:
        return jsonify(error="No file received"), 400

    ext = file.filename.rsplit(".", 1)[-1].lower() if "." in file.filename else ""
    if ext not in ALLOWED_EXTENSIONS:
        return jsonify(error="Unsupported file type"), 400

    data = file.read()
    if not data:
        return jsonify(error="Empty file"), 400

    start = time.perf_counter()

    try:
        raw_text = extract_pdf(data) if ext == "pdf" else extract_docx(data)
    except Exception:
        return jsonify(error="Could not read the file"), 400

    cleaned = clean_text(raw_text)
    word_count = len(cleaned.split())
    if word_count < MIN_WORDS:
        return jsonify(error="No text could be extracted"), 400

    features = vectorizer.transform([cleaned])
    probabilities = classifier.predict_proba(features)[0]
    classes = classifier.classes_

    top_idx = probabilities.argsort()[::-1][:3]
    top = [{"category": str(classes[i]),
            "confidence": round(float(probabilities[i]), 4)} for i in top_idx]
    margin = float(probabilities[top_idx[0]] - probabilities[top_idx[1]])

    elapsed_ms = int((time.perf_counter() - start) * 1000)

    return jsonify(
        category=top[0]["category"],
        confidence=top[0]["confidence"],
        margin=round(margin, 4),
        match_level=match_level(margin),
        model_name=MODEL_NAME,
        model_version=MODEL_VERSION,
        text_length=word_count,
        inference_ms=elapsed_ms,
        top_predictions=top,
    )


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000)