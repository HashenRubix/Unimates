import axios from "axios";


const api = axios.create({
  baseURL: "/",
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: "application/json" },
});


export const csrf = () => api.get("/sanctum/csrf-cookie");


export function parseError(err) {
  const d = err?.response?.data ?? {};
  return {
    status: err?.response?.status,
    code: d.code ?? d.error ?? d.reason ?? null,
    message: d.message ?? "Something went wrong. Please try again.",
    fields: d.errors ?? {},
  };
}

export default api;