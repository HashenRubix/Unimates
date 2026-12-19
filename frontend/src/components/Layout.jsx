import { Link, Outlet, useNavigate } from "react-router";
import { useAuth } from "../context/AuthContext";
import Avatar from "./Avatar";
import Logo from "./Logo";

export default function Layout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  async function handleLogout() {
    await logout();
    navigate("/login");
  }

  return (
      <div className="min-h-screen">
            <header className="border-b border-gray-200 bg-white/85 backdrop-blur">
        <nav className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-3">
          <Link to="/"><Logo className="text-2xl" /></Link>
          <div className="flex flex-wrap items-center gap-4 text-sm">
            <Link to="/" className="hover:underline">Home</Link>
            <Link to="/?category=boarding" className="hover:underline">Find Boarding</Link>
            <Link to="/posts/new" className="hover:underline">Add Post</Link>
            {user?.role === "admin" && (
              <Link to="/admin/approvals" className="hover:underline">Approvals</Link>
            )}
            <Link to="/profile" className="flex items-center gap-2 hover:underline">
              <Avatar user={user} size="sm" />
              <span className="text-gray-600">{user?.name}</span>
            </Link>
            <button onClick={handleLogout} className="rounded-full bg-[#0a1f44] px-4 py-2 text-white">
              Log out
            </button>
          </div>
        </nav>
      </header>
      <main className="mx-auto max-w-5xl px-4 py-6">
        <Outlet />
      </main>
    </div>
  );
}