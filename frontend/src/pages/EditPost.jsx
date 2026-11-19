import { useEffect, useState } from "react";
import { Navigate, useParams } from "react-router";
import api from "../lib/api";
import PostForm from "../components/PostForm";

export default function EditPost() {
  const { id } = useParams();
  const [post, setPost] = useState(null);
  const [status, setStatus] = useState("loading"); // loading | ready | missing

  useEffect(() => {
    let cancelled = false;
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

  if (status === "loading") return <p className="text-gray-500">Loading…</p>;
  if (status === "missing") return <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">That post could not be found.</p>;

  
  if (!post.is_owner) return <Navigate to="/" replace />;

  return <PostForm post={post} />;
}