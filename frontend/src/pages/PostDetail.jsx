import { useEffect, useState } from "react";
import { Link, useNavigate, useParams } from "react-router";
import api, { csrf, parseError } from "../lib/api";
import PostCard from "../components/PostCard";
import Comments from "../components/Comments";

export default function PostDetail() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [post, setPost] = useState(null);
  const [status, setStatus] = useState("loading"); // loading | ready | missing
  const [notice, setNotice] = useState("");

  useEffect(() => {
    let cancelled = false;
    setStatus("loading");
    api
      .get(`/api/posts/${id}`)
      .then(({ data }) => {
        if (cancelled) return;
        setPost(data.data ?? data);
        setStatus("ready");
      })
      .catch(() => {
        if (!cancelled) setStatus("missing");
      });
    return () => {
      cancelled = true;
    };
  }, [id]);

  async function handleDelete(p) {
    if (!window.confirm("Delete this post? This cannot be undone.")) return;
    setNotice("");
    try {
      await csrf();
      await api.delete(`/api/posts/${p.id}`);
      navigate("/");
    } catch (err) {
      setNotice(parseError(err).message);
    }
  }

  return (
    <div className="mx-auto max-w-2xl">
      <Link to="/" className="mb-4 inline-block text-sm text-[#2979ff] underline">← Back to the feed</Link>

      {status === "loading" && <p className="text-gray-500">Loading…</p>}
      {status === "missing" && <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">That post could not be found.</p>}
      {notice && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{notice}</p>}

      {status === "ready" && (
        <>
          <PostCard post={post} onDelete={handleDelete} onUpdate={setPost} detail />
          <Comments postId={post.id} />
        </>
      )}
    </div>
  );
}