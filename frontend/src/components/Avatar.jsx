import { useState } from "react";

const SIZES = {
  sm: "h-8 w-8 text-sm",
  md: "h-12 w-12 text-lg",
  lg: "h-28 w-28 text-4xl",
};

// Shows the user's photo, or a grey circle with their first letter.
export default function Avatar({ user, size = "md" }) {
  const [failedSrc, setFailedSrc] = useState(null);
  const classes = SIZES[size] ?? SIZES.md;

  
  const src = user?.profile_image
    ? `/api/users/${user.id}/avatar?v=${encodeURIComponent(user.profile_image)}`
    : null;

  if (src && failedSrc !== src) {
    return (
      <img
        src={src}
        alt={`${user.name}'s profile`}
        onError={() => setFailedSrc(src)}
        className={`${classes} rounded-full object-cover`}
      />
    );
  }

  return (
    <span className={`${classes} flex items-center justify-center rounded-full bg-gray-200 font-semibold text-[#0a1f44]`}>
      {(user?.name ?? "?").trim().charAt(0).toUpperCase()}
    </span>
  );
}