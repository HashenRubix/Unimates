import { useState } from "react";
import { Link } from "react-router";
import api, { csrf, parseError } from "../lib/api";
import Logo from "../components/Logo";

// CHECK these names against backend RegisterRequest.php 
const FIELD_PROOF = "proof_document";

const input = "w-full rounded-xl bg-gray-100 px-4 py-3 outline-none focus:ring-2 focus:ring-[#2979ff] read-only:text-gray-500";

function Field({ error, children }) {
  return (
    <div>
      {children}
      {error && <p className="mt-1 text-sm text-red-600">{Array.isArray(error) ? error[0] : error}</p>}
    </div>
  );
}

export default function Register() {
  const [form, setForm] = useState({ name: "", email: "", university: "", password: "", password_confirmation: "" });
  const [file, setFile] = useState(null);
  const [domain, setDomain] = useState(null); // {allowed, university} or null
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState("");
  const [done, setDone] = useState(null); // "verify" | "pending"
  const [busy, setBusy] = useState(false);

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
  const needsProof = domain && !domain.allowed;

  async function checkDomain(email) {
    try {
      const { data } = await api.get("/api/domain-check", { params: { email } });
      setDomain(data);
      if (data.allowed && data.university) setForm((f) => ({ ...f, university: data.university }));
      if (!data.allowed && domain?.allowed) setForm((f) => ({ ...f, university: "" }));
      return data;
    } catch {
      setDomain(null);
      return null;
    }
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setErrors({}); setMessage(""); setBusy(true);
    try {
      const d = await checkDomain(form.email); 
      if (d && !d.allowed && !file) {
        setErrors({ [FIELD_PROOF]: ["Please attach proof that you are a student."] });
        return;
      }
      const body = new FormData();
      Object.entries(form).forEach(([k, v]) => body.append(k, v));
      if (file && !(d && d.allowed)) body.append(FIELD_PROOF, file);

      await csrf();
      await api.post("/api/register", body); 
      setDone(d && d.allowed ? "verify" : "pending");
    } catch (err) {
      const p = parseError(err);
      setErrors(p.fields);
      setMessage(p.status === 429 ? "Too many sign-ups from this network. Try again later." : Object.keys(p.fields).length ? "" : p.message);
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div className="mx-auto mt-16 max-w-sm px-4 text-center">
        <Logo />
        <p className="mt-6 rounded-xl bg-green-50 p-4 text-sm text-green-800">
          Account created. We sent a verification link to <b>{form.email}</b>; open it, then log in.
          {done === "pending" && " An admin will also review your proof document before you can log in."}
        </p>
        <Link to="/login" className="mt-4 inline-block text-[#2979ff] underline">Go to log in</Link>
      </div>
    );
  }

  return (
    <div className="mx-auto mt-10 max-w-sm px-4">
      <div className="mb-6 text-center"><Logo /></div>
      {message && <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{message}</p>}

      <form onSubmit={handleSubmit} className="space-y-4">
        <Field error={errors.name}>
          <input className={input} placeholder="Name" autoComplete="name" required value={form.name} onChange={set("name")} />
        </Field>
        <Field error={errors.email}>
          <input className={input} type="email" placeholder="Email" autoComplete="email" required
            value={form.email} onChange={set("email")} onBlur={() => form.email.includes("@") && checkDomain(form.email)} />
        </Field>
        <Field error={errors.university}>
          <input className={input} placeholder="University" required value={form.university}
            readOnly={!!domain?.allowed} onChange={set("university")} />
          {domain?.allowed && <p className="mt-1 text-xs text-gray-500">Filled in from your university email.</p>}
        </Field>

        {needsProof && (
          <Field error={errors[FIELD_PROOF]}>
            <label className="block text-sm">
              Proof of student status <span className="text-red-600">*</span>
              <input type="file" accept=".jpg,.jpeg,.png,.pdf" className="mt-1 block w-full text-sm"
                onChange={(e) => setFile(e.target.files[0] ?? null)} />
            </label>
            <p className="mt-1 text-xs text-red-600">
              * Your email is not from a partner university. Upload a student ID or enrolment letter (jpg, png or pdf, max 5 MB). An admin will review it.
            </p>
          </Field>
        )}

        <Field error={errors.password}>
          <input className={input} type="password" placeholder="Password" autoComplete="new-password" required
            value={form.password} onChange={set("password")} />
        </Field>
        <input className={input} type="password" placeholder="Confirm password" autoComplete="new-password" required
          value={form.password_confirmation} onChange={set("password_confirmation")} />

        <button disabled={busy} className="w-full rounded-full bg-[#0a1f44] py-3 text-white disabled:opacity-50">
          {busy ? "Creating…" : "Register"}
        </button>
      </form>

      <p className="mt-6 text-center text-sm text-gray-600">
        Already have an account? <Link to="/login" className="text-[#2979ff] underline">Log in</Link>
      </p>
    </div>
  );
}