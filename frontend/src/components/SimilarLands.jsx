import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { api } from "@/lib/featureApi";
import { formatArea, formatNpr } from "@/lib/format";
import { PATHS } from "@/routes/paths";

// With landId: similar plots. Without: picks based on the buyer's saved lands.
export default function SimilarLands({ landId }) {
  const [lands, setLands] = useState([]);

  useEffect(() => {
    let live = true;
    setLands([]);
    api(landId ? `lands/${landId}/similar` : "recommendations")
      .then((data) => live && setLands(Array.isArray(data) ? data : []))
      .catch((e) => console.warn("Recommendations:", e.message));
    return () => {
      live = false;
    };
  }, [landId]);

  if (!lands.length) return null;

  return (
    <section>
      <h2 style={{ fontSize: "1.3rem" }}>
        {landId ? "Similar plots" : "Recommended for you"}
      </h2>
      <ul
        className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        style={{ listStyle: "none", padding: 0 }}
      >
        {lands.map((l) => (
          <li key={l.id} className="sheet sheet-pad">
            <Link to={PATHS.land(l.id)} className="link font-semibold">
              {l.title}
            </Link>
            <p className="text-sm text-muted">
              {l.municipality}-{l.ward}, {l.district}
            </p>
            <p className="num mt-3">
              {formatArea(l.area_aana)} at {formatNpr(l.price_per_aana)} per
              aana
            </p>
            <p className="text-sm text-muted">{l.match}% match</p>
          </li>
        ))}
      </ul>
    </section>
  );
}
