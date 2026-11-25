import { useEffect, useRef, useState } from "react";
import { Link, useNavigate } from "react-router";
import api, { csrf, parseError } from "../lib/api";
import MapPreview from "./MapPreview";

const MAX_BYTES = 2 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];
const input = "w-full rounded-xl bg-white px-4 py-3 outline-none focus:ring-2 focus:ring-[#2979ff]";

function FieldError({ messages }) {
  if (!messages) return null;
  return <p className="mt-1 text-sm text-red-600">{Array.isArray(messages) ? messages[0] : messages}</p>;
}

// Used for both "Add Post" and "Edit Post"
export default function PostForm({ post = null }) {
  const navigate = useNavigate();
  const fileRef = useRef(null);
  const imgsRef = useRef([]);

  const [categories, setCategories] = useState([]);
  const [title, setTitle] = useState(post?.title ?? "");
  const [description, setDescription] = useState(post?.description ?? "");
  const [categoryId, setCategoryId] = useState(post ? String(post.category.id) : "");
  const [coords, setCoords] = useState(post?.location ? { lat: post.location.lat, lng: post.location.lng } : null);
  const [locName, setLocName] = useState(post?.location?.name ?? "");
  const [locUrl, setLocUrl] = useState(post?.location?.url ?? "");
  const [removeIds, setRemoveIds] = useState([]);
  const [newImgs, setNewImgs] = useState([]); 
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);

  const keptExisting = (post?.images ?? []).filter((i) => !removeIds.includes(i.id));
  const total = keptExisting.length + newImgs.length;

  useEffect(() => {
    api
      .get("/api/categories")
      .then(({ data }) => setCategories(data.data))
      .catch(() => setMessage("Could not load the categories."));
  }, []);

  // Free the preview memory when leaving the page.
  useEffect(() => {
    imgsRef.current = newImgs;
  }, [newImgs]);
  useEffect(() => () => imgsRef.current.forEach((i) => URL.revokeObjectURL(i.url)), []);

  // These checks only save time. The server checks again and is the real protection.
  function onPickFiles(e) {
    const files = Array.from(e.target.files);
    e.target.value = "";
    setMessage("");

    const room = 4 - total;
    const accepted = [];
    for (const f of files) {
      if (!TYPES.includes(f.type)) {
        setMessage("Only JPG, PNG or WebP images are allowed.");
        continue;
      }
      if (f.size > MAX_BYTES) {
        setMessage("Each image must be 2 MB or smaller.");
        continue;
      }
      if (accepted.length >= room) {
        setMessage("A post can have at most 4 images.");
        break;
      }
      accepted.push({ file: f, url: URL.createObjectURL(f) });
    }
    if (accepted.length) setNewImgs((list) => [...list, ...accepted]);
  }

  function removeNew(index) {
    setNewImgs((list) => {
      URL.revokeObjectURL(list[index].url);
      return list.filter((_, i) => i !== index);
    });
  }

  function setPoint(lat, lng) {
    setCoords({ lat: Number(lat.toFixed(6)), lng: Number(lng.toFixed(6)) });
  }

  function clearLocation() {
    setCoords(null);
    setLocName("");
    setLocUrl("");
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setErrors({});
    setMessage("");
    setBusy(true);

    try {
      const body = new FormData();
      body.append("title", title);
      body.append("description", description);
      body.append("category_id", categoryId);
      if (coords) {
        body.append("latitude", coords.lat);
        body.append("longitude", coords.lng);
        if (locName.trim()) body.append("location_name", locName.trim());
        if (locUrl.trim()) body.append("location_url", locUrl.trim());
      }
      newImgs.forEach((i) => body.append("images[]", i.file));
      removeIds.forEach((id) => body.append("remove_image_ids[]", id));

      await csrf();
      if (post) await api.post(`/api/posts/${post.id}`, body);
      else await api.post("/api/posts", body);

      navigate("/");
    } catch (err) {
      const p = parseError(err);
      setErrors(p.fields);
      if (Object.keys(p.fields).length) setMessage("Please fix the highlighted fields.");
      else if (p.status === 429) setMessage("Too many requests. Please wait a minute.");
      else setMessage(p.message);
    } finally {
      setBusy(false);
    }
  }

  const imageErrors = Object.entries(errors)
    .filter(([key]) => key.startsWith("images"))
    .flatMap(([, msgs]) => msgs);

  return (
    <div className="mx-auto max-w-xl">
      <h1 className="mb-4 text-xl font-semibold">{post ? "Edit post" : "Add post"}</h1>
      {message && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{message}</p>}

      <form onSubmit={handleSubmit} className="space-y-4 rounded-2xl bg-gray-100 p-5">
        <div>
          <select className={input} required value={categoryId} onChange={(e) => setCategoryId(e.target.value)}>
            <option value="">Choose a category</option>
            {categories.map((c) => (
              <option key={c.id} value={c.id}>{c.name}</option>
            ))}
          </select>
          <FieldError messages={errors.category_id} />
        </div>

        <div>
          <input className={input} placeholder="Title" maxLength={150} required value={title} onChange={(e) => setTitle(e.target.value)} />
          <FieldError messages={errors.title} />
        </div>

        <div>
          <textarea className={input} rows={5} placeholder="Description" maxLength={5000} required value={description} onChange={(e) => setDescription(e.target.value)} />
          <FieldError messages={errors.description} />
        </div>

        <div>
          <div className="mb-2 text-sm text-gray-600">Images ({total}/4, up to 2 MB each)</div>
          <div className="flex flex-wrap gap-2">
            {keptExisting.map((img) => (
              <div key={img.id} className="relative">
                <img src={img.url} alt="Current" className="h-20 w-20 rounded-xl object-cover" />
                <button type="button" onClick={() => setRemoveIds((ids) => [...ids, img.id])} aria-label="Remove image"
                  className="absolute -right-2 -top-2 h-6 w-6 rounded-full bg-red-600 text-xs text-white">×</button>
              </div>
            ))}
            {newImgs.map((img, i) => (
              <div key={img.url} className="relative">
                <img src={img.url} alt="New" className="h-20 w-20 rounded-xl object-cover" />
                <button type="button" onClick={() => removeNew(i)} aria-label="Remove image"
                  className="absolute -right-2 -top-2 h-6 w-6 rounded-full bg-red-600 text-xs text-white">×</button>
              </div>
            ))}
            {total < 4 && (
              <button type="button" onClick={() => fileRef.current.click()}
                className="flex h-20 w-20 items-center justify-center rounded-xl bg-white text-2xl text-gray-500">+</button>
            )}
          </div>
          <input ref={fileRef} type="file" multiple accept=".jpg,.jpeg,.png,.webp" className="hidden" onChange={onPickFiles} />
          {imageErrors.map((m, i) => <FieldError key={i} messages={m} />)}
        </div>

        <div>
          <div className="mb-2 flex items-center justify-between text-sm text-gray-600">
            <span>Location (optional): click the map to drop a pin</span>
            {coords && <button type="button" onClick={clearLocation} className="text-red-600 underline">Clear</button>}
          </div>
          <MapPreview lat={coords?.lat} lng={coords?.lng} onPick={setPoint} className="h-64" />
          {coords && (
            <p className="mt-1 text-xs text-gray-500">Pin at {coords.lat}, {coords.lng}</p>
          )}
          <FieldError messages={errors.latitude ?? errors.longitude} />
        </div>

        {coords && (
          <>
            <div>
              <input className={input} placeholder="Place name (optional)" maxLength={150} value={locName} onChange={(e) => setLocName(e.target.value)} />
              <FieldError messages={errors.location_name} />
            </div>
            <div>
              <input className={input} type="url" placeholder="Link, https://… (optional)" maxLength={255} value={locUrl} onChange={(e) => setLocUrl(e.target.value)} />
              <FieldError messages={errors.location_url} />
            </div>
          </>
        )}

                <div className="flex items-center gap-3">
          <button disabled={busy} className="rounded-full bg-[#0a1f44] px-6 py-3 text-white disabled:opacity-50">
            {busy ? "Saving…" : post ? "Save changes" : "Publish"}
          </button>
          <Link to="/" className="text-sm text-gray-600 underline">Cancel</Link>
        </div>

        <p className="text-sm font-medium text-red-600">
          {post?.expires_at
            ? `Notice: this post will be deleted automatically on ${new Date(post.expires_at).toLocaleDateString(undefined, { day: "numeric", month: "short", year: "numeric" })}. We will email you 2 days before.`
            : "Notice: this post will be deleted automatically 2 months after it is published. We will email you 2 days before."}
        </p>
      </form>
    </div>
  );
}