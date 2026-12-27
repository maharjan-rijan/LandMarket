import { useState } from "react";
import { Navigate, useLocation, useNavigate } from "react-router-dom";
import { useData } from "@/store/DataContext";
import client, { getErrors } from "@/lib/api";
import { ACCEPT, checkFiles, expectedNames } from "@/lib/documentRules";
import { PATHS } from "@/routes/paths";
import Button from "@/components/ui/Button";
import Input from "@/components/ui/Input";
import FileInput from "@/components/ui/FileInput";
import PageHeader from "@/components/common/PageHeader";

const blank = { type: "", files: [] };
const isDone = (s) =>
  s.type && s.files.length > 0 && !checkFiles(s.type, s.files);
const isSide = (f) => /^citizenship[\s_-](front|back)\./i.test(f.name);

export default function AddLandDocuments() {
  const { createLand } = useData();
  const navigate = useNavigate();
  const { pathname, state } = useLocation();
  const [sections, setSections] = useState([blank]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");

  // Opened directly, without filling in the listing first
  if (!state?.draft) return <Navigate to={PATHS.seller.newListing} replace />;
  const { draft, landId } = state;
  const total = draft.documents.length;

  const update = (i, patch) =>
    setSections((all) => all.map((s, n) => (n === i ? { ...s, ...patch } : s)));

  function pickFiles(i, picked) {
    const old = sections[i].files;
    // citizenship front and back may be chosen one at a time
    const merge =
      sections[i].type === "Citizenship" && [...old, ...picked].every(isSide);
    const names = picked.map((f) => f.name.toLowerCase());
    update(i, {
      files: merge
        ? [
            ...old.filter((f) => !names.includes(f.name.toLowerCase())),
            ...picked,
          ]
        : picked,
    });
  }

  async function submit() {
    setSaving(true);
    setError("");
    try {
      let id = landId;
      if (!id) {
        const area = Number(draft.areaAana);
        const land = await createLand({
          title: draft.title.trim(),
          province: draft.province,
          district: draft.district,
          municipality: draft.municipality,
          ward: Number(draft.ward),
          tole: draft.tole.trim(),
          kitta_no: draft.kittaNo.trim(),
          areaAana: area,
          pricePerAana: Number(draft.pricePerAana),
          roadFt: Number(draft.roadFt),
          facing: draft.facing,
          documents: draft.documents,
          description: draft.description.trim(),
        });
        if (!land) throw new Error("not created");
        id = land.id;
        // remember it, so a retry does not create a second listing
        navigate(pathname, { replace: true, state: { draft, landId: id } });
      }
      const form = new FormData();
      sections.forEach((s) =>
        s.files.forEach((f) => form.append(`documents[${s.type}][]`, f)),
      );
      await client.post(`/seller/lands/${id}/documents`, form);
      navigate(PATHS.seller.listings, { replace: true });
    } catch (err) {
      setError(
        err.response ? getErrors(err).message : "Could not save. Try again.",
      );
      setSaving(false);
    }
  }

  return (
    <>
      <PageHeader
        title="Add documents"
        text={`Upload the ${total} documents you selected.`}
      />
      <div className="flex flex-col gap-5">
        {sections.map((s, i) => {
          const warning = s.type ? checkFiles(s.type, s.files) : "";
          const used = sections.slice(0, i).map((x) => x.type);
          return (
            <section key={i} className="sheet sheet-pad flex flex-col gap-3">
              <h2 className="font-semibold">
                Document {i + 1} of {total}
              </h2>
              <Input
                as="select"
                label="Document type"
                name={`type-${i}`}
                value={s.type}
                disabled={saving || i < sections.length - 1}
                onChange={(e) => update(i, { type: e.target.value, files: [] })}
              >
                <option value="">Select document</option>
                {draft.documents.map((d) => (
                  <option key={d} value={d} disabled={used.includes(d)}>
                    {d}
                  </option>
                ))}
              </Input>
              {s.type && (
                <FileInput
                  label={`Upload ${s.type}`}
                  hint={`File name must be: ${expectedNames(s.type)}`}
                  error={warning}
                  accept={ACCEPT}
                  multiple={s.type === "Citizenship"}
                  disabled={saving}
                  files={s.files}
                  onSelect={(picked) => pickFiles(i, picked)}
                  onRemove={(n) =>
                    update(i, { files: s.files.filter((_, x) => x !== n) })
                  }
                />
              )}
            </section>
          );
        })}

        {error && (
          <p className="error-text" role="alert">
            {error}
          </p>
        )}

        <div className="flex gap-3">
          {sections.length < total ? (
            <Button
              type="button"
              disabled={!isDone(sections.at(-1))}
              onClick={() => setSections((all) => [...all, blank])}
            >
              Add next document
            </Button>
          ) : (
            sections.every(isDone) && (
              <Button type="button" disabled={saving} onClick={submit}>
                {saving ? "Submitting..." : "Submit"}
              </Button>
            )
          )}
          {!landId && (
            <Button
              type="button"
              variant="ghost"
              onClick={() =>
                navigate(PATHS.seller.newListing, { state: { draft } })
              }
            >
              Back to listing
            </Button>
          )}
        </div>
      </div>
    </>
  );
}
