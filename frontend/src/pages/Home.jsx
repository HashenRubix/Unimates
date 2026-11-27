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
  const [params, setParams] = useSearchParams();
  const slug = params.get("category") ?? "";
  const search = params.get("search") ?? "";

  const [posts, setPosts] = useState([]);
  const [meta, setMeta] = useState({ page: 1, last: 1 });
  const [status, setStatus] = useState("loading"); // loading | ready | error
  const [more, setMore] = useState(false);
  const [notice, setNotice] = useState("");

  const fetchPage = useCallback(
    (page) =>
      api
        .get("/api/posts", {
          params: { page, ...(slug ? { category: slug } : {}), ...(search ? { search } : {}) },
        })
        .then((r) => r.data),
    [slug, search],
  );

  // Reload from page 1 whenever the category or the search changes.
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

  // A rating 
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

  // The search lives in the URL (?search=...), so reload and the Back button keep it.
  function handleSearch(e) {
    e.preventDefault();
    const value = String(new FormData(e.currentTarget).get("search") ?? "").trim().slice(0, 100);
    const next = new URLSearchParams(params);
    if (value) next.set("search", value);
    else next.delete("search");
    setParams(next);
  }

  function clearSearch() {
    const next = new URLSearchParams(params);
    next.delete("search");
    setParams(next);
  }

  // Category tabs keep the current search.
  function tabTo(tabSlug) {
    const q = new URLSearchParams();
    if (tabSlug) q.set("category", tabSlug);
    if (search) q.set("search", search);
    const qs = q.toString();
    return qs ? `/?${qs}` : "/";
  }

  return (
    <div className="mx-auto max-w-2xl">
      <form key={search} onSubmit={handleSearch} className="mb-4 flex gap-2">
        <input
          name="search"
          type="search"
          maxLength={100}
          defaultValue={search}
          placeholder="Search posts…"
          aria-label="Search posts"
          className="w-full rounded-full bg-gray-100 px-5 py-3 outline-none focus:ring-2 focus:ring-[#2979ff]"
        />
        <button className="rounded-full bg-[#0a1f44] px-5 py-3 text-sm text-white">Search</button>
      </form>

      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-2">
          {TABS.map((t) => (
            <Link
              key={t.slug}
              to={tabTo(t.slug)}
              className={`rounded-full px-4 py-2 text-sm ${slug === t.slug ? "bg-[#0a1f44] text-white" : "bg-gray-100"}`}
            >
              {t.label}
            </Link>
          ))}
        </div>
        <Link to="/posts/new" className="rounded-full bg-[#2979ff] px-4 py-2 text-sm text-white">Add post</Link>
      </div>

      {search && (
        <p className="mb-4 text-sm text-gray-600">
          Results for “{search}”{" "}
          <button onClick={clearSearch} className="text-[#2979ff] underline">Clear search</button>
        </p>
      )}

      {notice && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{notice}</p>}
      {status === "loading" && <p className="text-gray-500">Loading…</p>}
      {status === "error" && <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">Could not load posts. Please try again.</p>}
      {status === "ready" && posts.length === 0 && (
        <p className="text-gray-500">{search ? "No posts match your search." : "No posts here yet. Be the first to add one."}</p>
      )}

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