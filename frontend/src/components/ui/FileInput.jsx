import { useId, useState } from "react";

// File box with click and drag-and-drop. The parent keeps the files and checks them.
export default function FileInput({
  label, hint, error, accept, multiple = false, disabled = false,
  files = [], onSelect, onRemove,
}) {
  const id = useId();
  const [over, setOver] = useState(false);

  const send = (list) => {
    const picked = [...list];
    if (!disabled && picked.length) onSelect(multiple ? picked : picked.slice(0, 1));
  };

  return (
    <div className="flex flex-col gap-2">
      <span className="font-semibold text-sm">{label}</span>

      <label
        htmlFor={id}
        onDragOver={(e) => { e.preventDefault(); setOver(true); }}
        onDragLeave={() => setOver(false)}
        onDrop={(e) => { e.preventDefault(); setOver(false); send(e.dataTransfer.files); }}
        className={`flex flex-col items-center gap-1 rounded-lg border-2 border-dashed p-6 text-center
          focus-within:ring-2 ${over ? "bg-black/5" : ""}
          ${disabled ? "cursor-not-allowed opacity-50" : "cursor-pointer hover:bg-black/5"}`}
      >
        <span className="font-semibold">Choose file{multiple ? "s" : ""}</span>
        <span className="text-sm text-muted">or drag and drop here</span>
        <span className="text-sm text-muted">PDF, JPG or PNG, up to 5 MB</span>
        <input
          id={id}
          type="file"
          className="sr-only"
          accept={accept}
          multiple={multiple}
          disabled={disabled}
          aria-invalid={error ? "true" : undefined}
          onChange={(e) => {
            send(e.target.files);
            e.target.value = ""; // allows choosing the same file again
          }}
        />
      </label>

      {hint && <p className="hint">{hint}</p>}

      {files.length > 0 && (
        <ul className="flex flex-col gap-2" style={{ listStyle: "none", padding: 0 }}>
          {files.map((f, i) => (
            <li key={f.name + i} className="flex items-center justify-between gap-3 rounded border p-2 text-sm">
              <span className="min-w-0 truncate">{f.name}</span>
              <span className="flex shrink-0 gap-3">
                <span className="text-muted">{Math.ceil(f.size / 1024)} KB</span>
                <button type="button" className="link" disabled={disabled}
                  onClick={() => onRemove(i)} aria-label={`Remove ${f.name}`}>
                  Remove
                </button>
              </span>
            </li>
          ))}
        </ul>
      )}

      {error && <p className="error-text" role="alert">{error}</p>}
    </div>
  );
}