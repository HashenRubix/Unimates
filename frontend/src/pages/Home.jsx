import { useAuth } from "../context/AuthContext";

// Placeholder until the feed is built in Phase 5.
export default function Home() {
  const { user } = useAuth();
  return (
    <div className="rounded-2xl bg-gray-100 p-6">
      <h1 className="text-xl font-semibold">Welcome, {user.name}</h1>
      <p className="mt-2 text-gray-600">The feed arrives in Phase 5.</p>
    </div>
  );
}