import { useEffect, useState } from "react";
import client, { getErrors } from "@/lib/api";
import { useAuth } from "@/context/AuthContext";
import { openDocument } from "@/lib/openDocument";
import Button from "@/components/ui/Button";

export default function DocumentAccess({ landId }) {
  const { user } = useAuth();
  const isBuyer = user?.role === "buyer";
  const [access, setAccess] = useState(null);
  const [error, setError] = useState("");
  const url = `/lands/${landId}/document-access`;

  const load = () =>
    client.get(url).then((r) => setAccess(r.data)).catch((e) => setError(getErrors(e).message));

  useEffect(() => {
    setAccess(null);
    setError("");
    if (isBuyer) load();
  }, [landId, isBuyer]);

  if (!isBuyer) return null;

  const ask = () => client.post(url).then(load).catch((e) => setError(getErrors(e).message));
  const status = access?.status;

  return (
    <div className="sheet sheet-pad flex flex-col gap-2">
      <p className="font-semibold">Seller documents</p>
      {access && (!status || status === "rejected" || status === "revoked") && (
        <Button type="button" onClick={ask}>Request to view documents</Button>
      )}
      {status === "pending" && <p className="text-sm text-muted">Waiting for the seller to allow access.</p>}
      {status === "rejected" && <p className="text-sm text-muted">Your last request was rejected.</p>}
      {access?.documents.map((d) => (
        <button key={d.id} type="button" className="link text-sm"
          onClick={() => openDocument(d.id).catch(() => { setError("Access is no longer available."); load(); })}>
          {d.type}: {d.name}
        </button>
      ))}
      {error && <p className="error-text" role="alert">{error}</p>}
    </div>
  );
}
