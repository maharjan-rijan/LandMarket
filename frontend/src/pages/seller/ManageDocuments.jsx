import { useCallback, useEffect, useState } from "react";
import { Link, useParams } from "react-router-dom";
import client, { getErrors } from "@/lib/api";
import { ACCEPT, checkFiles, expectedNames } from "@/lib/documentRules";
import { openDocument } from "@/lib/openDocument";
import { PATHS } from "@/routes/paths";
import Button from "@/components/ui/Button";
import FileInput from "@/components/ui/FileInput";
import PageHeader from "@/components/common/PageHeader";

export default function ManageDocuments() {
  const { id } = useParams();
  const [data, setData] = useState(null);
  const [picked, setPicked] = useState({}); // type => new files
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const url = `/seller/lands/${id}/document-manager`;

  const load = useCallback(
    () => client.get(url).then((r) => setData(r.data)).catch((e) => setError(getErrors(e).message)),
    [url],
  );
  useEffect(() => { load(); }, [load]);

  const run = async (action) => {
    setBusy(true);
    setError("");
    try { await action(); await load(); }
    catch (e) { setError(getErrors(e).message); }
    finally { setBusy(false); }
  };

  const save = (type) =>
    run(async () => {
      const form = new FormData();
      form.append("type", type);
      picked[type].forEach((f) => form.append("files[]", f));
      await client.post(url, form);
      setPicked((p) => ({ ...p, [type]: [] }));
    });

  const respond = (requestId, status) =>
    run(() => client.patch(`/seller/document-requests/${requestId}`, { status }));

  if (!data) return <p>{error || "Loading..."}</p>;

  return (
    <>
      <PageHeader title="Documents" text={data.title} />
      <div className="flex flex-col gap-5">
        <Link to={PATHS.seller.listings} className="link text-sm">Back to listings</Link>
        {error && <p className="error-text" role="alert">{error}</p>}

        {data.types.map((type) => {
          const files = picked[type] ?? [];
          const current = data.documents.filter((d) => d.type === type);
          const warning = checkFiles(type, files);
          return (
            <section key={type} className="sheet sheet-pad flex flex-col gap-3">
              <h2 className="font-semibold">{type}</h2>
              {current.length === 0 && <p className="text-muted text-sm">Not uploaded yet.</p>}
              {current.map((d) => (
                <p key={d.id} className="text-sm">
                  {d.name}{" "}
                  <button type="button" className="link"
                    onClick={() => openDocument(d.id).catch(() => setError("Could not open the file."))}>
                    View
                  </button>
                </p>
              ))}
              <FileInput
                label={current.length ? "Replace" : "Upload"}
                hint={`File name must be: ${expectedNames(type)}`}
                error={warning}
                accept={ACCEPT}
                multiple={type === "Citizenship"}
                disabled={busy}
                files={files}
                onSelect={(list) => setPicked((p) => ({ ...p, [type]: list }))}
                onRemove={(n) => setPicked((p) => ({ ...p, [type]: files.filter((_, i) => i !== n) }))}
              />
              {files.length > 0 && !warning && (
                <Button type="button" disabled={busy} onClick={() => save(type)}>
                  Save {type}
                </Button>
              )}
            </section>
          );
        })}

        <section className="sheet sheet-pad flex flex-col gap-3">
          <h2 className="font-semibold">Buyer requests</h2>
          {data.requests.length === 0 && <p className="text-muted text-sm">No requests yet.</p>}
          {data.requests.map((r) => (
            <div key={r.id} className="flex flex-wrap items-center justify-between gap-3">
              <span>{r.buyer_name} ({r.buyer_email}): {r.status}</span>
              <span className="flex gap-3">
                {r.status === "pending" && (
                  <>
                    <button type="button" className="link" disabled={busy}
                      onClick={() => respond(r.id, "approved")}>Allow</button>
                    <button type="button" className="link" disabled={busy}
                      onClick={() => respond(r.id, "rejected")}>Reject</button>
                  </>
                )}
                {r.status === "approved" && (
                  <button type="button" className="link" disabled={busy}
                    onClick={() => respond(r.id, "revoked")}>Remove access</button>
                )}
              </span>
            </div>
          ))}
        </section>
      </div>
    </>
  );
}
