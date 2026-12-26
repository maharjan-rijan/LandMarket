import { useEffect, useState } from "react";
import { MapContainer, TileLayer, Circle, CircleMarker, Popup, useMapEvents } from "react-leaflet";
import "leaflet/dist/leaflet.css";

function ClickHandler({ onClick }) {
  useMapEvents({ click: (e) => onClick([e.latlng.lat, e.latlng.lng]) });
  return null;
}

export default function MapSearch({ apiUrl = "/api" }) {
  const [center, setCenter] = useState([27.7172, 85.324]);
  const [km, setKm] = useState(3);
  const [items, setItems] = useState([]);
  const [error, setError] = useState("");

  useEffect(() => {
    const ctrl = new AbortController();
    const timer = setTimeout(async () => {
      try {
        const q = new URLSearchParams({ lat: center[0], lng: center[1], km });
        const res = await fetch(`${apiUrl}/listings/search?${q}`, {
          signal: ctrl.signal, headers: { Accept: "application/json" },
        });
        if (!res.ok) throw new Error();
        setItems(await res.json());
        setError("");
      } catch (e) {
        if (e.name !== "AbortError") setError("Could not load land. Try again.");
      }
    }, 300);
    return () => { clearTimeout(timer); ctrl.abort(); };
  }, [center, km, apiUrl]);

  return (
    <section className="space-y-3">
      <label className="flex items-center gap-3">
        Within {km} km
        <input type="range" min="1" max="25" value={km} onChange={(e) => setKm(+e.target.value)} />
      </label>
      <p>{error || `${items.length} plots found. Click the map to move the search.`}</p>
      <MapContainer center={center} zoom={13} style={{ height: 480 }}>
        <TileLayer url="https://tile.openstreetmap.org/{z}/{x}/{y}.png" attribution="© OpenStreetMap contributors" />
        <ClickHandler onClick={setCenter} />
        <Circle center={center} radius={km * 1000} />
        {items.map((l) => (
          <CircleMarker key={l.id} radius={8}
            center={[l.location.coordinates[1], l.location.coordinates[0]]}>
            <Popup>{l.title}<br />Rs. {Number(l.price).toLocaleString("en-IN")}<br />{l.area_sqm} m²</Popup>
          </CircleMarker>
        ))}
      </MapContainer>
    </section>
  );
}
