import { useRef, useState } from "react";
import { useAuth } from "../context/AuthContext";
import api, { csrf, parseError } from "../lib/api";
import Avatar from "../components/Avatar";

const MAX_BYTES = 2 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];

export default function Profile() {
  const { user, refresh } = useAuth();
  const fileRef = useRef(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [ok, setOk] = useState("");

  // These two checks only save time. The server checks again and is the real protection.
  async function onPick(e) {
    const file = e.target.files[0];
    e.target.value = ""; 
    if (!file) return;

    setError("");
    setOk("");

    if (!TYPES.includes(file.type)) {
      setError("Please choose a JPG, PNG or WebP image.");
      return;
    }
    if (file.size > MAX_BYTES) {
      setError("That image is larger than 2 MB.");
      return;
    }

    setBusy(true);
    try {
      const body = new FormData();
      body.append("image", file);
      await csrf();
      await api.post("/api/profile/image", body);
      await refresh();
      setOk("Profile photo updated.");
    } catch (err) {
      const p = parseError(err);
      setError(p.fields.image?.[0] ?? (p.status === 429 ? "Too many uploads. Please wait a minute." : p.message));
    } finally {
      setBusy(false);
    }
  }

  async function onRemove() {
    if (!window.confirm("Remove your profile photo?")) return;

    setError("");
    setOk("");
    setBusy(true);
    try {
      await csrf();
      await api.delete("/api/profile/image");
      await refresh();
      setOk("Profile photo removed.");
    } catch (err) {
      setError(parseError(err).message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-xl font-semibold">Profile</h1>

      {error && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}
      {ok && <p className="mb-4 rounded-xl bg-green-50 p-3 text-sm text-green-800">{ok}</p>}

      <div className="rounded-2xl bg-gray-100 p-6">
        <div className="flex flex-col items-center gap-4">
          <Avatar user={user} size="lg" />

          <input ref={fileRef} type="file" accept=".jpg,.jpeg,.png,.webp" className="hidden" onChange={onPick} />

          <div className="flex gap-2">
            <button
              disabled={busy}
              onClick={() => fileRef.current.click()}
              className="rounded-full bg-[#0a1f44] px-4 py-2 text-sm text-white disabled:opacity-50"
            >
              {busy ? "Working…" : user.profile_image ? "Change photo" : "Add photo"}
            </button>
            {user.profile_image && (
              <button
                disabled={busy}
                onClick={onRemove}
                className="rounded-full bg-white px-4 py-2 text-sm text-red-600 disabled:opacity-50"
              >
                Remove
              </button>
            )}
          </div>
          <p className="text-xs text-gray-500">JPG, PNG or WebP, up to 2 MB.</p>
        </div>

        <dl className="mt-6 space-y-3 text-sm">
          <div>
            <dt className="text-gray-500">Name</dt>
            <dd className="font-medium">{user.name}</dd>
          </div>
          <div>
            <dt className="text-gray-500">Email</dt>
            <dd className="font-medium">{user.email}</dd>
          </div>
          <div>
            <dt className="text-gray-500">University</dt>
            <dd className="font-medium">{user.university ?? "—"}</dd>
          </div>
        </dl>
      </div>
    </div>
  );
}