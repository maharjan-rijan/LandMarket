import client, { getErrors } from "@/lib/api";

// Used by the feature components. Token and base URL come from api.js.
export async function api(path, { method = "GET", body } = {}) {
  try {
    const { data } = await client({ url: `/${path}`, method, data: body });
    return data;
  } catch (err) {
    throw new Error(getErrors(err).message);
  }
}