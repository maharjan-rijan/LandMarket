import json, pathlib, sys
import joblib, numpy as np, pandas as pd

path = pathlib.Path(__file__).parent / "model.joblib"
if not path.exists():
    print(json.dumps({"available": False, "reason": "Model is not trained yet."})); sys.exit()
saved, x = joblib.load(path), json.load(sys.stdin)
if x["district"] not in saved["districts"]:
    print(json.dumps({"available": False, "reason": "No training data for this district."})); sys.exit()
p = saved["model"].predict(pd.DataFrame([x]))[0]
rate = lambda v: int(round(float(np.exp(v)), -3))
s = saved["spread"]
print(json.dumps({"available": True, "low": rate(p - s), "mid": rate(p), "high": rate(p + s),
                  "rows": saved["rows"]}))
