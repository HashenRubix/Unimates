import { useState } from "react";
import api, { csrf, parseError } from "../lib/api";
import { daysLeft } from "../lib/time";

function Stars({ value, onPick, disabled }) {
  const [hover, setHover] = useState(0);
  const shown = hover || value || 0;

  return (
    <div className="flex items-center" onMouseLeave={() => setHover(0)}>
      {[1, 2, 3, 4, 5].map((n) => (
        <button
          key={n}
          type="button"
          disabled={disabled}
          aria-label={`${n} ${n === 1 ? "star" : "stars"}`}
          onMouseEnter={() => setHover(n)}
          onClick={() => onPick(n)}
          className={`px-0.5 text-2xl leading-none disabled:opacity-50 ${n <= shown ? "text-amber-500" : "text-gray-300"}`}
        >
          ★
        </button>
      ))}
    </div>
  );
}

// Shows how trusted a post is, and lets approved users rate it.
export default function RatingBox({ post, onChange }) {
  const { rating } = post;
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function send(request) {
    setBusy(true);
    setError("");
    try {
      await csrf();
      const { data } = await request();
      onChange?.(data.data ?? data); // the server's reply replaces the post
    } catch (err) {
      const p = parseError(err);
      setError(p.status === 429 ? "Too many ratings. Please wait a minute." : (p.fields.rating?.[0] ?? p.message));
    } finally {
      setBusy(false);
    }
  }

  const rate = (n) => send(() => api.post(`/api/posts/${post.id}/rating`, { rating: n }));
  const withdraw = () => send(() => api.delete(`/api/posts/${post.id}/rating`));

  const avg = rating.average == null ? null : Number(rating.average).toFixed(1);
  const noun = rating.count === 1 ? "rating" : "ratings";
  const left = daysLeft(post.expires_at);

  let summary;
  if (rating.status === "unreliable") {
    summary = (
      <p className="rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700">
        Rated unreliable (★ {avg}, {rating.count} {noun}). This post will be removed{" "}
        {left === 0 ? "today" : `in ${left} ${left === 1 ? "day" : "days"}`}.
      </p>
    );
  } else if (rating.status === "accurate") {
    summary = (
      <p className="text-sm font-medium text-green-700">
        ★ {avg} ({rating.count} {noun}) · Rated accurate
      </p>
    );
  } else if (rating.status === "mixed") {
    summary = (
      <p className="text-sm text-gray-700">
        ★ {avg} ({rating.count} {noun})
      </p>
    );
  } else {
    summary = (
      <p className="text-sm text-gray-500">
        Not enough ratings yet{rating.count > 0 ? ` (${rating.count} so far)` : ""}
      </p>
    );
  }

  return (
    <div className="mt-3">
      {summary}

      {rating.can_rate && (
        <div className="mt-2">
          <div className="text-xs text-gray-600">How accurate is the information in this post? (ratings are anonymous)</div>
          <Stars value={rating.my_rating} onPick={rate} disabled={busy} />
          {rating.my_rating && (
            <div className="text-xs text-gray-600">
              Your rating: {rating.my_rating}{" "}
              <button type="button" disabled={busy} onClick={withdraw} className="text-red-600 underline">
                Remove my rating
              </button>
            </div>
          )}
        </div>
      )}

      {post.is_owner && <p className="mt-2 text-xs text-gray-500">You can't rate your own post.</p>}
      {error && <p className="mt-1 text-sm text-red-600">{error}</p>}
    </div>
  );
}