import { useEffect, useState } from "react";
import { api } from "@/lib/featureApi";
import { formatNpr } from "@/lib/format";

export default function SavedSearches() {
  const [data, setData] = useState({ searches: [], alerts: [] });
  const [error, setError] = useState("");

  const load = () =>
    api("saved-searches")
      .then(setData)
      .catch((e) => setError(e.message));
  useEffect(() => {
    load();
    const timer = setInterval(load, 60000); // check for new alerts every minute
    return () => clearInterval(timer);
  }, []);

  const run = async (path, options) => {
    try {
      await api(path, options);
      setError("");
      await load();
    } catch (e) {
      setError(e.message);
    }
  };

  function save(e) {
    e.preventDefault();
    const body = Object.fromEntries(
      [...new FormData(e.target)].filter(([, v]) => v),
    );
    run("saved-searches", { method: "POST", body });
  }

  return (
    <section className="space-y-4">
      <form onSubmit={save} className="flex flex-wrap gap-2">
        <input
          name="district"
          placeholder="District"
          required
          className="border p-2"
        />
        <input
          name="municipality"
          placeholder="Municipality (optional)"
          className="border p-2"
        />
        <input
          name="max_price"
          type="number"
          min="1"
          placeholder="Maximum price"
          className="border p-2"
        />
        <input
          name="min_area_sqm"
          type="number"
          min="1"
          placeholder="Minimum area (m²)"
          className="border p-2"
        />
        <button type="submit">Save search</button>
      </form>
      {error && <p>{error}</p>}
      <h2>Saved searches</h2>
      <ul>
        {data.searches.map((s) => (
          <li key={s.id}>
            {s.municipality ? `${s.municipality}, ` : ""}
            {s.district}{" "}
            <button
              onClick={() =>
                run(`saved-searches/${s.id}`, { method: "DELETE" })
              }
            >
              Delete
            </button>
          </li>
        ))}
      </ul>
      <h2>Alerts ({data.alerts.filter((a) => !a.read).length} new)</h2>
      <ul>
        {data.alerts.map((a) => (
          <li key={a.id} className={a.read ? "" : "font-bold"}>
            {a.title}: {formatNpr(a.price)}{" "}
            {!a.read && (
              <button
                onClick={() => run(`alerts/${a.id}/read`, { method: "POST" })}
              >
                Mark read
              </button>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}
