export async function api(path, { method = "GET", body } = {}) {
  const token = localStorage.getItem("token"); // match your login code
  const res = await fetch(`/api/${path}`, {
    method,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token && { Authorization: `Bearer ${token}` }),
    },
    body: body && JSON.stringify(body),
  });
  const data = res.status === 204 ? null : await res.json();
  if (!res.ok) throw new Error(data?.message || "Request failed");
  return data;
}
