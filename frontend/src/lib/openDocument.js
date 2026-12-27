import client from "@/lib/api";

// A normal link cannot send the login token, so fetch the file and show it
export async function openDocument(id) {
  const tab = window.open("", "_blank"); // open first, or the browser blocks it
  try {
    const { data } = await client.get(`/documents/${id}`, { responseType: "blob" });
    const url = URL.createObjectURL(data);
    if (tab) tab.location = url;
    setTimeout(() => URL.revokeObjectURL(url), 60000);
  } catch (err) {
    tab?.close();
    throw err;
  }
}
