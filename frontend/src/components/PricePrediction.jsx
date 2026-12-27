import { useEffect, useState } from "react";
import { api } from "@/lib/featureApi";
import { formatNpr } from "@/lib/format";

export default function PricePrediction({
  district,
  municipality,
  facing,
  areaAana,
  roadFt,
  onUse,
}) {
  const [result, setResult] = useState(null);
  const query = new URLSearchParams({
    district,
    municipality,
    facing,
    area_aana: areaAana,
    road_ft: roadFt,
  }).toString();

  useEffect(() => setResult(null), [query]); // inputs changed: drop the old answer

  const check = () =>
    api(`price-prediction?${query}`)
      .then(setResult)
      .catch((e) => setResult({ available: false, reason: e.message }));

  return (
    <div className="space-y-2">
      <button
        type="button"
        onClick={check}
        className="link"
        disabled={
          !district || !municipality || !(areaAana > 0) || !(roadFt > 0)
        }
      >
        Predict price
      </button>
      {result && !result.available && <p>{result.reason}</p>}
      {result?.available && (
        <p>
          Estimated {formatNpr(result.mid)} per aana (likely range{" "}
          {formatNpr(result.low)} to {formatNpr(result.high)}). Trained on{" "}
          {result.rows} listings; not an official valuation.{" "}
          {onUse && (
            <button
              type="button"
              className="link"
              onClick={() => onUse(result.mid)}
            >
              Use this price
            </button>
          )}
        </p>
      )}
    </div>
  );
}
