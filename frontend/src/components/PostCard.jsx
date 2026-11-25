import { useState } from "react";
import { Link } from "react-router";
import Avatar from "./Avatar";
import MapPreview from "./MapPreview";
import RatingBox from "./RatingBox";
import { timeAgo } from "../lib/time";

const BADGES = {
  "lost-found": "bg-amber-100 text-amber-800",
  "skill-swap": "bg-purple-100 text-purple-800",
  boarding: "bg-emerald-100 text-emerald-800",
};

export default function PostCard({ post, onDelete, onUpdate, detail = false }) {
  const [showMap, setShowMap] = useState(false);
  const { author, category, location, images } = post;
  const safeLink = location?.url && location.url.startsWith("https://") ? location.url : null;
  const count = post.comments_count ?? 0;
  const trust = author.trust?.average;
  const unreliable = post.rating?.status === "unreliable";

  return (
    <article className={`rounded-2xl bg-gray-100 p-5 ${unreliable ? "ring-2 ring-red-300" : ""}`}>
      <header className="flex items-center gap-3">
        <Avatar user={author} size="md" />
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <span className="truncate font-medium">{author.name}</span>
            {trust != null && (
              <span
                title="Average accuracy rating across this author's posts"
                className="rounded-full bg-white px-2 py-0.5 text-xs text-gray-600"
              >
                Trust {Number(trust).toFixed(1)} ★
              </span>
            )}
          </div>
          <div className="truncate text-xs text-gray-500">
            {author.university ?? "—"} · {timeAgo(post.created_at)}
          </div>
        </div>
        <span className={`shrink-0 rounded-full px-3 py-1 text-xs font-medium ${BADGES[category.slug] ?? "bg-gray-200 text-gray-700"}`}>
          {category.name}
        </span>
      </header>

      <h2 className="mt-4 break-words text-lg font-semibold">
        {detail ? post.title : <Link to={`/posts/${post.id}`} className="hover:underline">{post.title}</Link>}
      </h2>
      <p className="mt-1 whitespace-pre-line break-words text-gray-700">{post.description}</p>

      {post.rating && <RatingBox post={post} onChange={onUpdate} />}

      {images.length > 0 && (
        <div className={`mt-4 grid gap-2 ${images.length === 1 ? "grid-cols-1" : "grid-cols-2"}`}>
          {images.map((img) => (
            <img
              key={img.id}
              src={img.url}
              alt={`Photo for ${post.title}`}
              loading="lazy"
              className="h-48 w-full rounded-xl object-cover"
            />
          ))}
        </div>
      )}

      {location && (
        <div className="mt-4">
          <div className="flex flex-wrap items-center gap-3 text-sm">
            <span className="font-medium">{location.name || "Location"}</span>
            {safeLink && (
              <a href={safeLink} target="_blank" rel="noopener noreferrer" className="text-[#2979ff] underline">
                Open link
              </a>
            )}
            <button onClick={() => setShowMap((v) => !v)} className="rounded-full bg-white px-3 py-1">
              {showMap ? "Hide map" : "Show map"}
            </button>
          </div>
          {showMap && <MapPreview lat={location.lat} lng={location.lng} className="mt-3 h-56" />}
        </div>
      )}

      {post.expires_at && (
        <p className="mt-3 text-xs text-gray-500">
          Expires on {new Date(post.expires_at).toLocaleDateString(undefined, { day: "numeric", month: "short", year: "numeric" })}
        </p>
      )}

      <div className="mt-4 flex flex-wrap items-center gap-2">
        {!detail && (
          <Link to={`/posts/${post.id}`} className="rounded-full bg-white px-4 py-2 text-sm">
            {count} {count === 1 ? "comment" : "comments"}
          </Link>
        )}
        {post.is_owner && (
          <Link to={`/posts/${post.id}/edit`} className="rounded-full bg-[#0a1f44] px-4 py-2 text-sm text-white">
            Edit
          </Link>
        )}
        {post.can_delete && (
          <button onClick={() => onDelete(post)} className="rounded-full bg-white px-4 py-2 text-sm text-red-600">
            Delete
          </button>
        )}
      </div>
    </article>
  );
}