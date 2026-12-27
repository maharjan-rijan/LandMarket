import argparse, json, pathlib
import joblib, numpy as np, pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestRegressor
from sklearn.linear_model import Ridge
from sklearn.metrics import mean_absolute_error, r2_score
from sklearn.model_selection import cross_val_score, train_test_split
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler

here = pathlib.Path(__file__).parent
args = argparse.ArgumentParser()
args.add_argument("--csv", default=here / "lands.csv")
args.add_argument("--min-rows", type=int, default=100)
args = args.parse_args()

df = pd.read_csv(args.csv).dropna().drop_duplicates()
df = df[(df.area_aana > 0) & (df.price_per_aana > 0)]
if len(df) < args.min_rows:
    raise SystemExit(f"Only {len(df)} rows; need at least {args.min_rows}.")

cats, nums = ["district", "municipality", "facing"], ["area_aana", "road_ft"]
X, y = df[cats + nums], np.log(df.price_per_aana)   # log: prices are skewed
Xtr, Xte, ytr, yte = train_test_split(X, y, test_size=0.2, random_state=42)

def build(model):
    prep = ColumnTransformer([("c", OneHotEncoder(handle_unknown="ignore"), cats),
                              ("n", StandardScaler(), nums)])
    return make_pipeline(prep, model)

models = {"linear (ridge)": build(Ridge()),
          "random forest": build(RandomForestRegressor(n_estimators=200, random_state=42))}
cv = {n: -cross_val_score(m, Xtr, ytr, cv=5, scoring="neg_mean_absolute_error").mean()
      for n, m in models.items()}
best = min(cv, key=cv.get)          # chosen on training data only

def score(pred):
    return {"MAE_npr_per_aana": round(mean_absolute_error(np.exp(yte), np.exp(pred))),
            "R2": round(r2_score(np.exp(yte), np.exp(pred)), 3)}

medians = ytr.groupby(Xtr.district).median()
report = {"rows": len(df), "chosen": best,
          "baseline (district median)": score(Xte.district.map(medians).fillna(ytr.median()))}
for name, m in models.items():
    report[name] = score(m.fit(Xtr, ytr).predict(Xte))

errors = np.abs(yte - models[best].predict(Xte))
joblib.dump({"model": models[best], "spread": float(np.quantile(errors, 0.8)),
             "districts": sorted(Xtr.district.unique()), "rows": len(df)}, here / "model.joblib")
(here / "report.json").write_text(json.dumps(report, indent=2))
print(json.dumps(report, indent=2))
