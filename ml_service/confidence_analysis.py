from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.model_selection import train_test_split

from preprocess import clean_text

SEED = 42
BASE = Path(__file__).parent
MODEL_DIR = BASE / "models"

# ---- Rebuild exactly the same split as train_model.py ----
df = pd.read_csv(BASE / "data" / "Resume.csv")
df = df.dropna(subset=["Resume_str", "Category"])
df = df.drop_duplicates(subset="Resume_str").reset_index(drop=True)
df["clean"] = df["Resume_str"].apply(lambda t: clean_text(" ".join(str(t).split())))
df = df[df["clean"].str.len() > 0]
X, y = df["clean"], df["Category"]

X_train, X_temp, y_train, y_temp = train_test_split(
    X, y, test_size=0.30, stratify=y, random_state=SEED)
X_val, X_test, y_val, y_test = train_test_split(
    X_temp, y_temp, test_size=0.50, stratify=y_temp, random_state=SEED)

# Validation + test were never used for training the saved model,
# so together they give a steadier picture of confidence behaviour.
X_held = pd.concat([X_val, X_test])
y_held = pd.concat([y_val, y_test]).values

vectorizer = joblib.load(MODEL_DIR / "tfidf_vectorizer.joblib")
classifier = joblib.load(MODEL_DIR / "classifier.joblib")
classes = classifier.classes_

proba = classifier.predict_proba(vectorizer.transform(X_held))
order = np.argsort(proba, axis=1)[:, ::-1]
rows = np.arange(len(proba))

top1 = classes[order[:, 0]]
top1_conf = proba[rows, order[:, 0]]
top2_conf = proba[rows, order[:, 1]]
margin = top1_conf - top2_conf

correct = top1 == y_held
top3_correct = np.array([truth in classes[o[:3]] for truth, o in zip(y_held, order)])

print(f"Held-out resumes: {len(y_held)}")
print(f"Top-1 accuracy: {correct.mean():.3f}")
print(f"Top-3 accuracy: {top3_correct.mean():.3f}")
print(f"Mean top-1 score when right: {top1_conf[correct].mean():.3f}")
print(f"Mean top-1 score when wrong: {top1_conf[~correct].mean():.3f}")


def accuracy_by_bin(values, edges, title):
    bins = pd.cut(values, edges, right=False)
    table = (pd.DataFrame({"bin": bins, "correct": correct})
             .groupby("bin", observed=True)["correct"].agg(["count", "mean"]))
    table.columns = ["resumes", "accuracy"]
    print(f"\n{title}")
    print(table.round(3))


accuracy_by_bin(top1_conf, [0, 0.2, 0.3, 0.4, 0.5, 1.01], "Accuracy by top-1 score")
accuracy_by_bin(margin, [0, 0.05, 0.1, 0.2, 0.3, 1.01], "Accuracy by margin (top-1 minus top-2)")