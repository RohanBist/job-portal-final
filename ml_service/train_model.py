"""
Trains Logistic Regression and Random Forest on the resume dataset.
  python train_model.py        -> normal run, saves the model
  python train_model.py 6      -> experiment: drops the first 6 words of every
                                  resume (the job title); does NOT save the model
"""
import json
import sys
import time
import warnings
from datetime import datetime
from pathlib import Path

import joblib
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import pandas as pd
import sklearn
from sklearn.ensemble import RandomForestClassifier
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (ConfusionMatrixDisplay, accuracy_score,
                             classification_report, f1_score,
                             precision_score, recall_score)
from sklearn.model_selection import GridSearchCV, StratifiedKFold, train_test_split
from sklearn.pipeline import Pipeline

from preprocess import clean_text

warnings.filterwarnings("ignore")

SEED = 42
DROP_TITLE_WORDS = int(sys.argv[1]) if len(sys.argv) > 1 else 0
SAVE_MODEL = DROP_TITLE_WORDS == 0

BASE = Path(__file__).parent
CSV = BASE / "data" / "Resume.csv"
MODEL_DIR = BASE / "models"
REPORT_DIR = BASE / "reports"
MODEL_DIR.mkdir(exist_ok=True)
REPORT_DIR.mkdir(exist_ok=True)
TAG = f"drop{DROP_TITLE_WORDS}"


def evaluate(y_true, y_pred):
    return {
        "accuracy": accuracy_score(y_true, y_pred),
        "macro_precision": precision_score(y_true, y_pred, average="macro", zero_division=0),
        "macro_recall": recall_score(y_true, y_pred, average="macro", zero_division=0),
        "macro_f1": f1_score(y_true, y_pred, average="macro", zero_division=0),
    }


# ---------------------------------------------------------------- 1. Load
df = pd.read_csv(CSV)
df = df.dropna(subset=["Resume_str", "Category"])
n_before = len(df)
df = df.drop_duplicates(subset="Resume_str").reset_index(drop=True)
print(f"Loaded {n_before} resumes, removed {n_before - len(df)} duplicates -> {len(df)} left")
print(f"Categories: {df['Category'].nunique()}")

# ---------------------------------------------------------- 2. Preprocess
def prepare(text):
    words = str(text).split()
    return clean_text(" ".join(words[DROP_TITLE_WORDS:]))

df["clean"] = df["Resume_str"].apply(prepare)
df = df[df["clean"].str.len() > 0]
X, y = df["clean"], df["Category"]

# ------------------------------------------- 3. Stratified 70 / 15 / 15 split
X_train, X_temp, y_train, y_temp = train_test_split(
    X, y, test_size=0.30, stratify=y, random_state=SEED)
X_val, X_test, y_val, y_test = train_test_split(
    X_temp, y_temp, test_size=0.50, stratify=y_temp, random_state=SEED)
print(f"Split sizes -> train {len(X_train)}, validation {len(X_val)}, test {len(X_test)}")

# ------------------------------------------------ 4. Models + tuning
# TF-IDF lives INSIDE the pipeline, so it is fitted only on the training part
# of each cross-validation fold (no data leakage).
def make_tfidf():
    return TfidfVectorizer(ngram_range=(1, 2), min_df=2,
                           max_features=10000, sublinear_tf=True)

candidates = {
    "logistic_regression": (
        Pipeline([("tfidf", make_tfidf()),
                  ("clf", LogisticRegression(max_iter=2000, class_weight="balanced",
                                             random_state=SEED))]),
        {"clf__C": [0.5, 2, 10]},
    ),
    "random_forest": (
        Pipeline([("tfidf", make_tfidf()),
                  ("clf", RandomForestClassifier(class_weight="balanced",
                                                 random_state=SEED, n_jobs=-1))]),
        {"clf__n_estimators": [200, 400],
         "clf__max_depth": [None, 40],
         "clf__min_samples_split": [2, 5]},
    ),
}

cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=SEED)
results = {}

for name, (pipeline, grid) in candidates.items():
    print(f"\n=== Tuning {name} (5-fold CV, scoring = macro F1) ===")
    search = GridSearchCV(pipeline, grid, scoring="f1_macro", cv=cv, n_jobs=1, verbose=1)
    search.fit(X_train, y_train)
    val_metrics = evaluate(y_val, search.predict(X_val))
    results[name] = {"search": search, "val": val_metrics}
    print("Best params:", search.best_params_)
    print(f"CV macro F1: {search.best_score_:.4f}")
    print("Validation:", {k: round(v, 4) for k, v in val_metrics.items()})

# --------------------------------------- 5. Pick the winner on VALIDATION
comparison = pd.DataFrame({n: r["val"] for n, r in results.items()}).T.round(4)
print("\n=== Validation comparison ===")
print(comparison)
comparison.to_csv(REPORT_DIR / f"validation_comparison_{TAG}.csv")

best_name = max(results, key=lambda n: results[n]["val"]["macro_f1"])
best = results[best_name]["search"].best_estimator_
print(f"\nSelected model: {best_name} (highest validation macro F1)")

# -------------------------------------- 6. Final TEST evaluation (once)
test_pred = best.predict(X_test)
test_metrics = evaluate(y_test, test_pred)
print("\n=== TEST results ===")
for k, v in test_metrics.items():
    print(f"{k}: {v:.4f}")
print("\n", classification_report(y_test, test_pred, zero_division=0))

fig, ax = plt.subplots(figsize=(14, 12))
ConfusionMatrixDisplay.from_predictions(
    y_test, test_pred, xticks_rotation=90, ax=ax, colorbar=False, cmap="Blues")
ax.set_title(f"Confusion matrix - {best_name} (test set)")
plt.tight_layout()
plt.savefig(REPORT_DIR / f"confusion_matrix_{TAG}.png", dpi=150)
plt.close()

# ------------------------------------ 7. Inference time (raw text -> result)
sample_raw = df.loc[X_test.index, "Resume_str"].head(50)
start = time.perf_counter()
for text in sample_raw:
    best.predict_proba([prepare(text)])
avg_ms = (time.perf_counter() - start) / len(sample_raw) * 1000
print(f"Average inference time: {avg_ms:.1f} ms per resume (cleaning + prediction, CPU)")

# --------------------------------------------------------------- 8. Save
if SAVE_MODEL:
    joblib.dump(best.named_steps["tfidf"], MODEL_DIR / "tfidf_vectorizer.joblib")
    joblib.dump(best.named_steps["clf"], MODEL_DIR / "classifier.joblib")
    meta = {
        "model_name": f"{best_name}_v1",
        "trained_at": datetime.now().isoformat(timespec="seconds"),
        "sklearn_version": sklearn.__version__,
        "classes": list(best.named_steps["clf"].classes_),
        "best_params": results[best_name]["search"].best_params_,
        "validation_metrics": results[best_name]["val"],
        "test_metrics": test_metrics,
        "avg_inference_ms": round(avg_ms, 1),
        "split_sizes": {"train": len(X_train), "validation": len(X_val), "test": len(X_test)},
        "seed": SEED,
    }
    with open(MODEL_DIR / "model_info.json", "w") as f:
        json.dump(meta, f, indent=2)
    print(f"\nSaved model files to {MODEL_DIR}")
else:
    print("\nExperiment run (title words dropped): model NOT saved.")