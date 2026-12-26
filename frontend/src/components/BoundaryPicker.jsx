import { MapContainer, TileLayer, Polygon, CircleMarker, useMapEvents } from "react-leaflet";
import "leaflet/dist/leaflet.css";

function AddPoint({ onAdd }) {
  useMapEvents({ click: (e) => onAdd([e.latlng.lng, e.latlng.lat]) });
  return null;
}

// value is a list of [lng, lat], ready to send as `boundary`
export default function BoundaryPicker({ value, onChange }) {
  const points = value.map(([lng, lat]) => [lat, lng]);
  return (
    <div className="space-y-2">
      <p>Click each corner of the plot in order (at least 3).</p>
      <MapContainer center={[27.7172, 85.324]} zoom={15} style={{ height: 380 }}>
        <TileLayer url="https://tile.openstreetmap.org/{z}/{x}/{y}.png" attribution="© OpenStreetMap contributors" />
        <AddPoint onAdd={(p) => onChange([...value, p])} />
        {points.length > 2 && <Polygon positions={points} />}
        {points.map((p, i) => <CircleMarker key={i} center={p} radius={4} />)}
      </MapContainer>
      <button type="button" onClick={() => onChange(value.slice(0, -1))}>Undo corner</button>
    </div>
  );
}
