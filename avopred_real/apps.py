from __future__ import annotations

import json
from pathlib import Path

import joblib
import pandas as pd
from flask import Flask, jsonify, request
from flask_cors import CORS


APP_ROOT = Path(__file__).resolve().parent
MODEL_DIR = APP_ROOT / "models"
MODEL_PATH = MODEL_DIR / "model.pkl"
METRICS_PATH = MODEL_DIR / "model_metrics.json"
FEATURE_COLUMNS = [
    "firmness",
    "hue",
    "saturation",
    "brightness",
    "sound_db",
    "weight_g",
    "size_cm3",
    "color_category",
]
DISPLAY_LABELS = {
    "breaking": "Breaking",
    "firm-ripe": "Firm-ripe",
    "hard": "Hard",
    "pre-conditioned": "Pre-conditioned",
    "ripe": "Ripe",
}
FALLBACK_RANGES = {
    "firmness": {"min": 10.3, "max": 98.8},
    "hue": {"min": 1, "max": 329},
    "saturation": {"min": 30, "max": 99},
    "brightness": {"min": 10, "max": 78},
    "sound_db": {"min": 30, "max": 79},
    "weight_g": {"min": 152, "max": 299},
    "size_cm3": {"min": 100, "max": 299},
}
FALLBACK_COLORS = ["black", "dark green", "green", "purple"]


def load_metadata() -> dict:
    if METRICS_PATH.exists():
        with METRICS_PATH.open("r", encoding="utf-8") as metadata_file:
            return json.load(metadata_file)
    return {}


metadata_document = load_metadata()
metadata = metadata_document.get("metadata", {})
model_name = metadata_document.get("best_model", "UnknownModel")
numeric_ranges = metadata.get("ranges", FALLBACK_RANGES)
allowed_colors = metadata.get("color_categories", FALLBACK_COLORS)

model = joblib.load(MODEL_PATH)
app = Flask(__name__)
CORS(app)


def api_error(message: str, status_code: int = 400):
    return jsonify({"error": message}), status_code


def normalize_result_label(value: str) -> str:
    return DISPLAY_LABELS.get(value.strip().lower(), value)


def validate_payload(payload: dict) -> dict:
    if not isinstance(payload, dict):
        raise ValueError("Request body must be a JSON object.")

    cleaned = {}

    for field in FEATURE_COLUMNS:
        if field not in payload:
            raise ValueError(f"Missing required field: {field}.")

    for field, limits in numeric_ranges.items():
        raw_value = payload.get(field)
        try:
            value = float(raw_value)
        except (TypeError, ValueError) as exc:
            raise ValueError(f"{field} must be numeric.") from exc

        minimum = float(limits["min"])
        maximum = float(limits["max"])
        if value < minimum or value > maximum:
            raise ValueError(f"{field} must be between {minimum} and {maximum}.")

        cleaned[field] = value

    color_value = str(payload.get("color_category", "")).strip().lower()
    if color_value not in allowed_colors:
        raise ValueError(f"color_category must be one of: {', '.join(allowed_colors)}.")

    cleaned["color_category"] = color_value
    return cleaned


@app.route("/health", methods=["GET"])
def health():
    return jsonify(
        {
            "status": "ok",
            "model_name": model_name,
            "classes": [normalize_result_label(label) for label in metadata.get("classes", [])],
        }
    )


@app.route("/predict", methods=["POST"])
def predict():
    payload = request.get_json(silent=True)

    try:
        features = validate_payload(payload)
    except ValueError as exc:
        return api_error(str(exc), 422)

    input_frame = pd.DataFrame([features], columns=FEATURE_COLUMNS)
    prediction_raw = str(model.predict(input_frame)[0]).strip().lower()

    response = {
        "result": normalize_result_label(prediction_raw),
        "raw_result": prediction_raw,
        "model_name": model_name,
    }

    if hasattr(model, "predict_proba"):
        probabilities = model.predict_proba(input_frame)[0]
        estimator = model.named_steps["model"] if hasattr(model, "named_steps") else model
        classes = [str(label).strip().lower() for label in getattr(estimator, "classes_", [])]
        probability_map = {
            normalize_result_label(label): round(float(probability), 4)
            for label, probability in zip(classes, probabilities)
        }
        response["probabilities"] = probability_map
        response["confidence"] = round(max(probability_map.values()), 4) if probability_map else None
    else:
        response["confidence"] = None

    return jsonify(response)


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)
