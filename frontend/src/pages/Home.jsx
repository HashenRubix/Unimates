import { useCallback, useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router";
import api, { csrf, parseError } from "../lib/api";
import PostCard from "../components/PostCard";

const TABS = [
  { slug: "", label: "All" },
  { slug: "lost-found", label: "Lost & Found" },
  { slug: "skill-swap", label: "Skill Swap" },
  { slug: "boarding", label: "Find Boarding" },
];

export default function Home() {
  const [params] = useSearchParams();
  const slug = params.get("category") ?? "";

  const [posts, setPosts] = useState([]);
  const [meta, setMeta] = useState({ page: 1, last: 1 });
  const [status, setStatus] = useState("loading"); // loading | ready | error
  const [more, setMore] = useState(false);
  const [notice, setNotice] = useState("");

  const fetchPage = useCallback(
    (page) => api.get("/api/posts", { params: { page, ...(slug ? { category: slug } : {}) } }).then((r) => r.data),
    [slug],
  );

  // Reload from page 1 whenever the category changes.
  useEffect(() => {
    let cancelled = false;
    setStatus("loading");
    setNotice("");
    fetchPage(1)
      .then((d) => {
        if (cancelled) return;
        setPosts(d.data);
        setMeta({ page: d.meta.current_page, last: d.meta.last_page });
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
      // Skip posts we already have (new posts can shift the pages).
      setPosts((list) => [...list, ...d.data.filter((p) => !list.some((x) => x.id === p.id))]);
      setMeta({ page: d.meta.current_page, last: d.meta.last_page });
    } catch (err) {
      setNotice(parseError(err).message);
    } finally {
      setMore(false);
    }
  }

    // A rating changed: replace that post with the server's new version.
  function handleUpdate(updated) {
    setPosts((list) => list.map((p) => (p.id === updated.id ? updated : p)));
  }

  async function handleDelete(post) {
    if (!window.confirm("Delete this post? This cannot be undone.")) return;
    setNotice("");
    try {
      await csrf();
      await api.delete(`/api/posts/${post.id}`);
      setPosts((list) => list.filter((p) => p.id !== post.id));
    } catch (err) {
      setNotice(parseError(err).message);
    }
  }

  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-2">
          {TABS.map((t) => (
            <Link
              key={t.slug}
              to={t.slug ? `/?category=${t.slug}` : "/"}
              className={`rounded-full px-4 py-2 text-sm ${slug === t.slug ? "bg-[#0a1f44] text-white" : "bg-gray-100"}`}
            >
              {t.label}
            </Link>
          ))}
        </div>
        <Link to="/posts/new" className="rounded-full bg-[#2979ff] px-4 py-2 text-sm text-white">Add post</Link>
      </div>

      {notice && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{notice}</p>}
      {status === "loading" && <p className="text-gray-500">Loading…</p>}
      {status === "error" && <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">Could not load posts. Please try again.</p>}
      {status === "ready" && posts.length === 0 && <p className="text-gray-500">No posts here yet. Be the first to add one.</p>}

      <div className="space-y-4">
        {posts.map((p) => (
            <PostCard key={p.id} post={p} onDelete={handleDelete} onUpdate={handleUpdate} />
        ))}
      </div>

      {status === "ready" && meta.page < meta.last && (
        <button disabled={more} onClick={loadMore} className="mx-auto mt-6 block rounded-full bg-gray-100 px-6 py-3 text-sm disabled:opacity-50">
          {more ? "Loading…" : "Load more"}
        </button>
      )}
    </div>
  );
}