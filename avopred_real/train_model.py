from __future__ import annotations

import json
from pathlib import Path

import joblib
import pandas as pd
from sklearn.base import clone
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import ExtraTreesClassifier, RandomForestClassifier
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, classification_report, f1_score
from sklearn.model_selection import StratifiedKFold, cross_validate, train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler


PROJECT_ROOT = Path(__file__).resolve().parent
DATASET_PATH = PROJECT_ROOT / "data" / "avocado_dataset.csv"
MODEL_DIR = PROJECT_ROOT / "models"
MODEL_PATH = MODEL_DIR / "model.pkl"
METRICS_PATH = MODEL_DIR / "model_metrics.json"

NUMERIC_COLUMNS = [
    "firmness",
    "hue",
    "saturation",
    "brightness",
    "sound_db",
    "weight_g",
    "size_cm3",
]
CATEGORICAL_COLUMNS = ["color_category"]
FEATURE_COLUMNS = NUMERIC_COLUMNS + CATEGORICAL_COLUMNS
TARGET_COLUMN = "ripeness"
RANDOM_STATE = 42


def build_pipeline(estimator):
    numeric_transformer = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="median")),
            ("scaler", StandardScaler()),
        ]
    )
    categorical_transformer = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="most_frequent")),
            ("onehot", OneHotEncoder(handle_unknown="ignore", sparse_output=False)),
        ]
    )

    preprocessor = ColumnTransformer(
        transformers=[
            ("numeric", numeric_transformer, NUMERIC_COLUMNS),
            ("categorical", categorical_transformer, CATEGORICAL_COLUMNS),
        ]
    )

    return Pipeline(
        steps=[
            ("preprocessor", preprocessor),
            ("model", clone(estimator)),
        ]
    )


def main() -> None:
    MODEL_DIR.mkdir(parents=True, exist_ok=True)
    dataset = pd.read_csv(DATASET_PATH)
    dataset["color_category"] = dataset["color_category"].astype(str).str.strip().str.lower()

    X = dataset[FEATURE_COLUMNS].copy()
    y = dataset[TARGET_COLUMN].astype(str).str.strip().str.lower()

    candidate_models = {
        "LogisticRegression": LogisticRegression(max_iter=3000, class_weight="balanced"),
        "RandomForestClassifier": RandomForestClassifier(
            n_estimators=400,
            random_state=RANDOM_STATE,
            class_weight="balanced",
        ),
        "ExtraTreesClassifier": ExtraTreesClassifier(
            n_estimators=400,
            random_state=RANDOM_STATE,
            class_weight="balanced",
        ),
    }

    X_train, X_test, y_train, y_test = train_test_split(
        X,
        y,
        test_size=0.2,
        random_state=RANDOM_STATE,
        stratify=y,
    )

    cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=RANDOM_STATE)
    model_results = {}
    best_model_name = None
    best_pipeline = None
    best_score = (-1.0, -1.0)

    for model_name, estimator in candidate_models.items():
        pipeline = build_pipeline(estimator)
        cv_results = cross_validate(
            pipeline,
            X_train,
            y_train,
            cv=cv,
            scoring={"accuracy": "accuracy", "macro_f1": "f1_macro"},
            n_jobs=1,
        )

        pipeline.fit(X_train, y_train)
        predictions = pipeline.predict(X_test)

        accuracy = accuracy_score(y_test, predictions)
        macro_f1 = f1_score(y_test, predictions, average="macro")

        model_results[model_name] = {
            "cv_accuracy_mean": float(cv_results["test_accuracy"].mean()),
            "cv_accuracy_std": float(cv_results["test_accuracy"].std()),
            "cv_macro_f1_mean": float(cv_results["test_macro_f1"].mean()),
            "cv_macro_f1_std": float(cv_results["test_macro_f1"].std()),
            "test_accuracy": float(accuracy),
            "test_macro_f1": float(macro_f1),
            "classification_report": classification_report(y_test, predictions, output_dict=True),
        }

        candidate_score = (macro_f1, float(cv_results["test_macro_f1"].mean()))
        if candidate_score > best_score:
            best_score = candidate_score
            best_model_name = model_name
            best_pipeline = pipeline

    if best_pipeline is None or best_model_name is None:
        raise RuntimeError("No model was trained.")

    final_pipeline = build_pipeline(candidate_models[best_model_name])
    final_pipeline.fit(X, y)
    joblib.dump(final_pipeline, MODEL_PATH)

    metrics = {
        "best_model": best_model_name,
        "selection_metric": "test_macro_f1",
        "models": model_results,
        "metadata": {
            "dataset_rows": int(len(dataset)),
            "feature_columns": FEATURE_COLUMNS,
            "numeric_columns": NUMERIC_COLUMNS,
            "categorical_columns": CATEGORICAL_COLUMNS,
            "target_column": TARGET_COLUMN,
            "classes": sorted(y.unique().tolist()),
            "color_categories": sorted(dataset["color_category"].unique().tolist()),
            "ranges": {
                column: {
                    "min": float(dataset[column].min()),
                    "max": float(dataset[column].max()),
                }
                for column in NUMERIC_COLUMNS
            },
        },
    }

    with METRICS_PATH.open("w", encoding="utf-8") as metrics_file:
        json.dump(metrics, metrics_file, indent=2, default=float)

    print(f"Best model: {best_model_name}")
    for model_name, result in model_results.items():
        print(
            f"{model_name}: "
            f"test_accuracy={result['test_accuracy']:.4f}, "
            f"test_macro_f1={result['test_macro_f1']:.4f}, "
            f"cv_macro_f1={result['cv_macro_f1_mean']:.4f}"
        )
    print(f"Saved model to {MODEL_PATH}")
    print(f"Saved metrics to {METRICS_PATH}")


if __name__ == "__main__":
    main()
