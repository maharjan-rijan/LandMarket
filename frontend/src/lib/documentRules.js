export const REQUIRED_DOCS = ["Lalpurja", "Citizenship"];
export const ACCEPT = ".pdf,.jpg,.jpeg,.png";

export const slug = (type) => type.toLowerCase().replace(/[\s-]+/g, "_");
const baseName = (file) => slug(file.name.replace(/\.[^.]+$/, ""));

export const expectedNames = (type) =>
  type === "Citizenship"
    ? "citizenship, or citizenship_front and citizenship_back"
    : slug(type);

// Returns "" when the files are correct, otherwise the warning to show
export function checkFiles(type, files) {
  if (!files.length) return "";
  if (files.some((f) => !/\.(pdf|jpe?g|png)$/i.test(f.name)))
    return "Only PDF, JPG or PNG files are allowed.";
  if (files.some((f) => f.size > 5 * 1024 * 1024)) return "Each file must be 5 MB or smaller.";

  const names = files.map(baseName).sort().join(",");
  if (type === "Citizenship") {
    if (files.length > 2) return "Citizenship allows at most 2 files.";
    if (names === "citizenship" || names === "citizenship_back,citizenship_front") return "";
    if (names === "citizenship_front") return "Add citizenship_back as well.";
    if (names === "citizenship_back") return "Add citizenship_front as well.";
  } else if (files.length === 1 && names === slug(type)) {
    return "";
  }
  return `Please Rename the document. Use: ${expectedNames(type)}`;
}
