import { useCallback, useEffect, useRef, useState } from "react";
import api, { csrf, parseError } from "../lib/api";
import Avatar from "./Avatar";
import { timeAgo } from "../lib/time";

const MAX_FILES = 3;
const MAX_BYTES = 5 * 1024 * 1024;
const EXTENSIONS = ["jpg", "jpeg", "png", "webp", "pdf", "doc", "docx", "ppt", "pptx", "xls", "xlsx", "txt"];
const ACCEPT = EXTENSIONS.map((e) => `.${e}`).join(",");
const input = "w-full rounded-xl bg-white px-4 py-3 outline-none focus:ring-2 focus:ring-[#2979ff]";

const extOf = (name) => name.split(".").pop().toLowerCase();

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function CommentItem({ comment, onDelete }) {
  const images = comment.attachments.filter((a) => a.kind === "image");
  const files = comment.attachments.filter((a) => a.kind === "file");

  return (
    <li className="rounded-2xl bg-gray-100 p-4">
      <div className="flex items-center gap-3">
        <Avatar user={comment.author} size="sm" />
        <div className="min-w-0 flex-1">
          <span className="font-medium">{comment.author.name}</span>
          <span className="ml-2 text-xs text-gray-500">{timeAgo(comment.created_at)}</span>
        </div>
        {comment.can_delete && (
          <button onClick={() => onDelete(comment)} className="text-sm text-red-600 underline">
            Delete
          </button>
        )}
      </div>

      {comment.body && <p className="mt-2 whitespace-pre-line break-words text-gray-800">{comment.body}</p>}

      {images.length > 0 && (
        <div className="mt-3 flex flex-wrap gap-2">
          {images.map((a) => (
            <img key={a.id} src={a.url} alt={a.name} loading="lazy" className="max-h-60 max-w-full rounded-xl object-contain" />
          ))}
        </div>
      )}

      {files.length > 0 && (
        <ul className="mt-3 space-y-1">
          {files.map((a) => (
            <li key={a.id}>
              {/* The server forces a download, so the file never opens inside the site. */}
              <a href={a.url} className="inline-block break-all rounded-full bg-white px-3 py-1 text-sm text-[#2979ff] underline">
                Download {a.name} ({formatSize(a.size)})
              </a>
            </li>
          ))}
        </ul>
      )}
    </li>
  );
}

export default function Comments({ postId }) {
  const fileRef = useRef(null);

  const [comments, setComments] = useState([]);
  const [meta, setMeta] = useState({ page: 1, last: 1, total: 0 });
  const [status, setStatus] = useState("loading"); // loading | ready | error
  const [more, setMore] = useState(false);
  const [notice, setNotice] = useState("");

  const [body, setBody] = useState("");
  const [files, setFiles] = useState([]);
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);

  const fetchPage = useCallback(
    (page) => api.get(`/api/posts/${postId}/comments`, { params: { page } }).then((r) => r.data),
    [postId],
  );

  useEffect(() => {
    let cancelled = false;
    setStatus("loading");
    fetchPage(1)
      .then((d) => {
        if (cancelled) return;
        setComments(d.data);
        setMeta({ page: d.meta.current_page, last: d.meta.last_page, total: d.meta.total });
        setStatus("ready");
      })
      .catch(() => {
        if (!cancelled) setStatus("error");
      });
    return () => {
      cancelled = true;
    };
  }, [fetchPage]);

  async function loadMore() {
    setMore(true);
    try {
      const d = await fetchPage(meta.page + 1);
      setComments((list) => [...list, ...d.data.filter((c) => !list.some((x) => x.id === c.id))]);
      setMeta({ page: d.meta.current_page, last: d.meta.last_page, total: d.meta.total });
      setNotice("");
    } catch (err) {
      setNotice(parseError(err).message);
    } finally {
      setMore(false);
    }
  }

  // These checks only save time. The server checks again and is the real protection.
  function onPickFiles(e) {
    const picked = Array.from(e.target.files);
    e.target.value = "";
    setMessage("");

    const accepted = [];
    for (const f of picked) {
      if (!EXTENSIONS.includes(extOf(f.name))) {
        setMessage("Allowed files: JPG, PNG, WebP, PDF, Word, PowerPoint, Excel and text files.");
        continue;
      }
      if (f.size > MAX_BYTES) {
        setMessage("Each file must be 5 MB or smaller.");
        continue;
      }
      if (files.length + accepted.length >= MAX_FILES) {
        setMessage("You can attach at most 3 files.");
        break;
      }
      accepted.push(f);
    }
    if (accepted.length) setFiles((list) => [...list, ...accepted]);
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setErrors({});
    setMessage("");
    setNotice("");

    if (!body.trim() && files.length === 0) {
      setErrors({ body: ["Write a comment or attach a file."] });
      return;
    }

    setBusy(true);
    try {
      const form = new FormData();
      if (body.trim()) form.append("body", body.trim());
      files.forEach((f) => form.append("attachments[]", f));

      await csrf();
      const { data } = await api.post(`/api/posts/${postId}/comments`, form);
      const created = data.data ?? data;

      setBody("");
      setFiles([]);
      setMeta((m) => ({ ...m, total: m.total + 1 }));
      if (meta.page >= meta.last) setComments((list) => [...list, created]);
      else setNotice("Comment posted. Use Load more to see it at the end.");
    } catch (err) {
      const p = parseError(err);
      setErrors(p.fields);
      if (p.status === 429) setMessage("You are commenting too fast. Please wait a minute.");
      else if (Object.keys(p.fields).length) setMessage("Please fix the highlighted problems.");
      else setMessage(p.message);
    } finally {
      setBusy(false);
    }
  }

  async function handleDelete(comment) {
    if (!window.confirm("Delete this comment?")) return;
    setNotice("");
    try {
      await csrf();
      await api.delete(`/api/comments/${comment.id}`);
      setComments((list) => list.filter((c) => c.id !== comment.id));
      setMeta((m) => ({ ...m, total: Math.max(0, m.total - 1) }));
    } catch (err) {
      setNotice(parseError(err).message);
    }
  }

  const attachmentErrors = Object.entries(errors)
    .filter(([key]) => key.startsWith("attachments"))
    .flatMap(([, msgs]) => msgs);

  return (
    <section className="mt-8">
      <h2 className="mb-3 text-lg font-semibold">
        Comments <span className="text-gray-500">({meta.total})</span>
      </h2>

      {notice && <p className="mb-3 rounded-xl bg-blue-50 p-3 text-sm text-blue-800">{notice}</p>}
      {status === "loading" && <p className="text-gray-500">Loading comments…</p>}
      {status === "error" && <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">Could not load comments.</p>}
      {status === "ready" && comments.length === 0 && <p className="text-gray-500">No comments yet. Be the first.</p>}

      <ul className="space-y-3">
        {comments.map((c) => (
          <CommentItem key={c.id} comment={c} onDelete={handleDelete} />
        ))}
      </ul>

      {status === "ready" && meta.page < meta.last && (
        <button disabled={more} onClick={loadMore} className="mx-auto mt-4 block rounded-full bg-gray-100 px-6 py-3 text-sm disabled:opacity-50">
          {more ? "Loading…" : "Load more"}
        </button>
      )}

      <form onSubmit={handleSubmit} className="mt-6 space-y-3 rounded-2xl bg-gray-100 p-4">
        {message && <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{message}</p>}

        <div>
          <textarea
            className={input}
            rows={3}
            maxLength={2000}
            placeholder="Write a comment…"
            value={body}
            onChange={(e) => setBody(e.target.value)}
          />
          {errors.body && <p className="mt-1 text-sm text-red-600">{errors.body[0]}</p>}
        </div>

        {files.length > 0 && (
          <ul className="flex flex-wrap gap-2">
            {files.map((f, i) => (
              <li key={`${f.name}-${i}`} className="flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm">
                <span className="max-w-[12rem] truncate">{f.name}</span>
                <span className="text-xs text-gray-500">{formatSize(f.size)}</span>
                <button type="button" aria-label={`Remove ${f.name}`} onClick={() => setFiles((list) => list.filter((_, j) => j !== i))} className="text-red-600">
                  ×
                </button>
              </li>
            ))}
          </ul>
        )}
        {attachmentErrors.map((m, i) => (
          <p key={i} className="text-sm text-red-600">{m}</p>
        ))}

        <div className="flex items-center gap-3">
          <input ref={fileRef} type="file" multiple accept={ACCEPT} className="hidden" onChange={onPickFiles} />
          <button
            type="button"
            disabled={files.length >= MAX_FILES}
            onClick={() => fileRef.current.click()}
            className="rounded-full bg-white px-4 py-2 text-sm disabled:opacity-50"
          >
            Attach files ({files.length}/{MAX_FILES})
          </button>
          <button disabled={busy} className="rounded-full bg-[#0a1f44] px-5 py-2 text-sm text-white disabled:opacity-50">
            {busy ? "Posting…" : "Comment"}
          </button>
        </div>
        <p className="text-xs text-gray-500">Up to 3 files, 5 MB each: images, PDF, Word, PowerPoint, Excel or text.</p>
      </form>
    </section>
  );
}