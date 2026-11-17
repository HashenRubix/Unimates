import { useState } from "react";
import { Link, useLocation, useNavigate, useSearchParams } from "react-router";
import { useAuth } from "../context/AuthContext";
import api, { csrf, parseError } from "../lib/api";
import Logo from "../components/Logo";

const input = "w-full rounded-xl bg-gray-100 px-4 py-3 outline-none focus:ring-2 focus:ring-[#2979ff]";

export default function Login() {
  const { login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [params] = useSearchParams();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [code, setCode] = useState(null);
  const [info, setInfo] = useState("");
  const [busy, setBusy] = useState(false);

  async function handleSubmit(e) {
    e.preventDefault();
    setError(""); setInfo(""); setCode(null); setBusy(true);
    try {
      await login(email, password);
      navigate(location.state?.from?.pathname ?? "/", { replace: true });
    } catch (err) {
      const p = parseError(err);
      setCode(p.code);
      if (p.status === 422) setError("Email or password is incorrect.");
      else if (p.status === 429) setError("Too many attempts. Please wait a minute and try again.");
      else if (p.status === 403 && p.code === "email_unverified") setError("Please verify your email first. Check your inbox for the link.");
      else if (p.status === 403 && p.code === "pending") setError("Your account is waiting for admin approval. We will let you in once it is reviewed.");
      else if (p.status === 403 && p.code === "rejected") setError("Your registration was rejected. Please contact the UniMates admin.");
      else setError(p.message);
    } finally {
      setBusy(false);
    }
  }

  async function resend() {
    setInfo("");
    try {
      await csrf();
      await api.post("/api/email/resend", { email });
      setInfo("If that email is registered and not yet verified, a new link has been sent.");
    } catch (err) {
      setInfo(parseError(err).status === 429 ? "Please wait a minute before asking again." : "Could not send. Try again later.");
    }
  }

  return (
    <div className="mx-auto mt-16 max-w-sm px-4">
      <div className="mb-6 text-center"><Logo /></div>

      {params.get("verified") === "1" && (
        <p className="mb-4 rounded-xl bg-green-50 p-3 text-sm text-green-800">Email verified. You can log in now.</p>
      )}
      {error && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}
      {info && <p className="mb-4 rounded-xl bg-blue-50 p-3 text-sm text-blue-800">{info}</p>}

      <form onSubmit={handleSubmit} className="space-y-4">
        <input className={input} type="email" placeholder="Email" autoComplete="email" required
          value={email} onChange={(e) => setEmail(e.target.value)} />
        <input className={input} type="password" placeholder="Password" autoComplete="current-password" required
          value={password} onChange={(e) => setPassword(e.target.value)} />
        <button disabled={busy} className="w-full rounded-full bg-[#0a1f44] py-3 text-white disabled:opacity-50">
          {busy ? "Logging in…" : "Log in"}
        </button>
      </form>

      {code === "email_unverified" && (
        <button onClick={resend} className="mt-3 w-full text-sm text-[#2979ff] underline">
          Resend verification email
        </button>
      )}

      <p className="mt-6 text-center text-sm text-gray-600">
        New here? <Link to="/register" className="text-[#2979ff] underline">Create an account</Link>
      </p>
    </div>
  );
}