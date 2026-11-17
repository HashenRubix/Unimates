import { useCallback, useEffect, useState } from "react";
import api, { parseError } from "../lib/api";

const STATUSES = ["pending", "approved", "rejected"];

const NOTE_FIELD = "review_note";

export default function AdminApprovals() {
  const [status, setStatus] = useState("pending");
  const [page, setPage] = useState(1);
  const [rows, setRows] = useState([]);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState(null);
  const [note, setNote] = useState("");
  const [docUrl, setDocUrl] = useState(null);
  const [docType, setDocType] = useState("");
  const [message, setMessage] = useState("");

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const { data } = await api.get("/api/admin/verifications", { params: { status, page } });
      setRows(data.data ?? []);
      setLastPage((data.meta ?? data).last_page ?? 1);
    } catch (err) {
      setMessage(parseError(err).message);
    } finally {
      setLoading(false);
    }
  }, [status, page]);

  useEffect(() => { load(); }, [load]);

  
  useEffect(() => () => { if (docUrl) URL.revokeObjectURL(docUrl); }, [docUrl]);

  function select(v) {
    setSelected(v); setDocUrl(null); setNote(""); setMessage("");
  }

  async function viewDocument() {
    setMessage("");
    try {
      const res = await api.get(`/api/admin/verifications/${selected.id}/document`, { responseType: "blob" });
      setDocType(res.data.type);
      setDocUrl(URL.createObjectURL(res.data));
    } catch {
      setMessage("Could not load the document.");
    }
  }

  async function decide(action) {
    setMessage("");
    try {
      await api.post(`/api/admin/verifications/${selected.id}/${action}`, action === "reject" ? { [NOTE_FIELD]: note } : {});
      setSelected(null); setDocUrl(null);
      await load();
    } catch (err) {
      const p = parseError(err);
      setMessage(p.status === 409 ? "This request was already reviewed." : p.message);
      if (p.status === 409) { setSelected(null); await load(); }
    }
  }

  const who = (v) => v.user ?? v; 

  return (
    <div>
      <h1 className="mb-4 text-xl font-semibold">Student approvals</h1>

      <div className="mb-4 flex gap-2">
        {STATUSES.map((s) => (
          <button key={s} onClick={() => { setStatus(s); setPage(1); setSelected(null); }}
            className={`rounded-full px-4 py-2 text-sm capitalize ${status === s ? "bg-[#0a1f44] text-white" : "bg-gray-100"}`}>
            {s}
          </button>
        ))}
      </div>

      {message && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{message}</p>}

      <div className="grid gap-4 md:grid-cols-2">
        <div className="space-y-2">
          {loading && <p className="text-gray-500">Loading…</p>}
          {!loading && rows.length === 0 && <p className="text-gray-500">Nothing here.</p>}
          {rows.map((v) => (
            <button key={v.id} onClick={() => select(v)}
              className={`block w-full rounded-2xl bg-gray-100 p-4 text-left ${selected?.id === v.id ? "ring-2 ring-[#2979ff]" : ""}`}>
              <div className="font-medium">{who(v).name ?? "—"}</div>
              <div className="text-sm text-gray-600">{who(v).email ?? "—"}</div>
              <div className="text-sm text-gray-600">{who(v).university ?? "—"}</div>
              <span className={`mt-1 inline-block rounded-full px-2 py-0.5 text-xs ${who(v).email_verified ? "bg-green-100 text-green-800" : "bg-yellow-100 text-yellow-800"}`}>
                {who(v).email_verified ? "Email verified" : "Email not verified"}
              </span>
            </button>
          ))}
          {lastPage > 1 && (
            <div className="flex items-center gap-3 pt-2 text-sm">
              <button disabled={page <= 1} onClick={() => setPage(page - 1)} className="rounded-full bg-gray-100 px-3 py-1 disabled:opacity-40">Prev</button>
              <span>Page {page} of {lastPage}</span>
              <button disabled={page >= lastPage} onClick={() => setPage(page + 1)} className="rounded-full bg-gray-100 px-3 py-1 disabled:opacity-40">Next</button>
            </div>
          )}
        </div>

        {selected && (
          <div className="rounded-2xl border border-gray-200 p-4">
            <h2 className="font-semibold">{who(selected).name}</h2>
            <p className="text-sm text-gray-600">{who(selected).email}</p>

            {!docUrl && (
              <button onClick={viewDocument} className="mt-3 rounded-full bg-gray-100 px-4 py-2 text-sm">View proof document</button>
            )}
            {docUrl && docType.startsWith("image/") && <img src={docUrl} alt="Proof document" className="mt-3 max-h-96 rounded-xl" />}
            {docUrl && docType === "application/pdf" && <iframe src={docUrl} title="Proof document" className="mt-3 h-96 w-full rounded-xl" />}

            {status === "pending" && (
              <div className="mt-4 space-y-2">
                <textarea value={note} onChange={(e) => setNote(e.target.value)} rows={3} placeholder="Note (shown when rejecting)"
                  className="w-full rounded-xl bg-gray-100 p-3 text-sm" />
                <div className="flex gap-2">
                  <button onClick={() => decide("approve")} className="rounded-full bg-[#0a1f44] px-4 py-2 text-white">Approve</button>
                  <button onClick={() => decide("reject")} className="rounded-full bg-red-600 px-4 py-2 text-white">Reject</button>
                </div>
              </div>
            )}
          </div>
        )}
      </div>
    </div>
  );
}