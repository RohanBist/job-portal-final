from pathlib import Path

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import pandas as pd

BASE = Path(__file__).parent
CSV = BASE / "data" / "Resume.csv"
OUT = BASE / "reports"
OUT.mkdir(exist_ok=True)

df = pd.read_csv(CSV)
print("Shape:", df.shape)
print("Columns:", df.columns.tolist())
print("\nMissing values:\n", df.isnull().sum())
print("\nDuplicate resumes:", df.duplicated(subset="Resume_str").sum())

counts = df["Category"].value_counts()
print("\nCategory counts:\n", counts)
print(f"\nLargest/smallest class ratio: {counts.max() / counts.min():.1f}")

df["length_words"] = df["Resume_str"].fillna("").str.split().str.len()
print("\nWords per resume:\n", df["length_words"].describe())
print("\nMean words by category:\n",
      df.groupby("Category")["length_words"].mean().round(0).sort_values())

plt.figure(figsize=(9, 7))
counts.sort_values().plot(kind="barh")
plt.title("Resumes per category")
plt.xlabel("Number of resumes")
plt.tight_layout()
plt.savefig(OUT / "category_distribution.png", dpi=150)
plt.close()

plt.figure(figsize=(8, 5))
df["length_words"].plot(kind="hist", bins=40)
plt.title("Resume length (words)")
plt.xlabel("Words")
plt.tight_layout()
plt.savefig(OUT / "resume_length.png", dpi=150)
plt.close()

print("\nSample resumes (first 200 characters):")
for _, row in df.sample(3, random_state=42).iterrows():
    print(f"[{row['Category']}] {str(row['Resume_str'])[:200]!r}\n")

print("Charts saved to:", OUT)