import { createContext, useCallback, useContext, useEffect, useState } from "react";
import api, { csrf } from "../lib/api";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  // Ask the server "who am I?". 401 means nobody is logged in.
  const refresh = useCallback(async () => {
    try {
      const { data } = await api.get("/api/user");
      setUser(data.data ?? data);
    } catch {
      setUser(null);
    }
  }, []);

  useEffect(() => {
    refresh().finally(() => setLoading(false));
  }, [refresh]);

  const login = async (email, password) => {
    await csrf();
    await api.post("/api/login", { email, password });
    await refresh();
  };

  const logout = async () => {
    await api.post("/api/logout");
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, logout, refresh }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}