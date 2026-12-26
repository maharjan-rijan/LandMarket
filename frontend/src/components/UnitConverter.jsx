import { useState } from "react";
import { hillToSqm, teraiToSqm, sqmToHill, sqmToTerai } from "@/lib/landUnits";

const systems = {
  hill: { label: "Ropani-Aana-Paisa-Dam", fields: ["ropani", "aana", "paisa", "dam"], toSqm: hillToSqm },
  terai: { label: "Bigha-Kattha-Dhur", fields: ["bigha", "kattha", "dhur"], toSqm: teraiToSqm },
};

export default function UnitConverter() {
  const [system, setSystem] = useState("hill");
  const [values, setValues] = useState({});
  const sqm = systems[system].toSqm(values);
  const show = (o) => Object.entries(o).map(([k, n]) => `${n} ${k}`).join(", ");

  return (
    <section className="space-y-3">
      <select value={system} onChange={(e) => { setSystem(e.target.value); setValues({}); }}>
        {Object.entries(systems).map(([k, s]) => <option key={k} value={k}>{s.label}</option>)}
      </select>
      <div className="flex flex-wrap gap-2">
        {systems[system].fields.map((f) => (
          <label key={f} className="capitalize">{f}
            <input type="number" min="0" step="any" className="block w-24 border p-2"
              value={values[f] ?? ""}
              onChange={(e) => setValues({ ...values, [f]: Math.max(0, +e.target.value) })} />
          </label>
        ))}
      </div>
      <p>{sqm.toFixed(2)} m² = {(sqm * 10.7639).toFixed(2)} sq ft</p>
      <p>{show(sqmToHill(sqm))}</p>
      <p>{show(sqmToTerai(sqm))}</p>
    </section>
  );
}
