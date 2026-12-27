import { useState } from "react";
import { api } from "@/lib/featureApi";
import { formatNpr } from "@/lib/format";

export default function PriceEstimate({
  district,
  municipality,
  ward,
  areaSqm,
  roadFt,
}) {
  const [result, setResult] = useState(null);
  const [error, setError] = useState("");

  async function check() {
    setError("");
    try {
      const q = new URLSearchParams({
        district,
        municipality,
        area_sqm: areaSqm,
      });
      if (ward) q.set("ward", ward);
      if (roadFt) q.set("road_ft", roadFt);
      setResult({ ...(await api(`price-estimate?${q}`)), key: q.toString() });
    } catch (e) {
      setError(e.message);
    }
  }

  return (
    <div className="space-y-2">
      <button
        type="button"
        onClick={check}
        disabled={!district || !municipality || !(areaSqm > 0)}
      >
        Suggest a price
      </button>
      {error && <p>{error}</p>}
      {result && !result.enough && (
        <p>Not enough similar listings yet ({result.count} found).</p>
      )}
      {result?.enough && (
        <p>
          Suggested total: {formatNpr(result.low)} to {formatNpr(result.high)}{" "}
          (middle {formatNpr(result.mid)}), from {result.count} listings in this{" "}
          {result.scope}. Based on asking prices, not a valuation.
        </p>
      )}
    </div>
  );
}
