import { createContext, useContext, useEffect, useState } from "react";
import type { ReactNode } from "react";
import { api } from "./api";
import type { User } from "./types";
type Context = {
  user: User | null;
  loading: boolean;
  setUser: (u: User | null) => void;
  login: (email: string, password: string) => Promise<User>;
  logout: () => Promise<void>;
  toast: (s: string, error?: boolean) => void;
  version: number;
  refresh: () => void;
};
const AppContext = createContext<Context>(null!);
export function AppProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null),
    [loading, setLoading] = useState(true),
    [message, setMessage] = useState<{ text: string; error: boolean } | null>(
      null,
    ),
    [version, setVersion] = useState(0);
  const toast = (text: string, error = false) => {
    setMessage({ text, error });
  };
  useEffect(() => {
    if (!message) return;
    const t = setTimeout(() => setMessage(null), 5000);
    return () => clearTimeout(t);
  }, [message]);
  useEffect(() => {
    const expire = () => {
      sessionStorage.removeItem("petcare_token");
      setUser(null);
    };
    window.addEventListener("petcare:unauthorized", expire);
    if (sessionStorage.getItem("petcare_token"))
      api<User>("me")
        .then(setUser)
        .catch(expire)
        .finally(() => setLoading(false));
    else setLoading(false);
    return () => window.removeEventListener("petcare:unauthorized", expire);
  }, []);
  const login = async (email: string, password: string) => {
    const r = await api<{ token: string; user: User }>("auth/login", "POST", {
      email,
      password,
    });
    sessionStorage.setItem("petcare_token", r.token);
    setUser(r.user);
    setVersion((v) => v + 1);
    return r.user;
  };
  const logout = async () => {
    try {
      await api("auth/logout", "POST");
    } finally {
      sessionStorage.removeItem("petcare_token");
      setUser(null);
    }
  };
  return (
    <AppContext.Provider
      value={{
        user,
        setUser,
        loading,
        login,
        logout,
        toast,
        version,
        refresh: () => setVersion((v) => v + 1),
      }}
    >
      {children}
      {message && (
        <div
          role="status"
          className={"toast " + (message.error ? "error" : "")}
          onClick={() => setMessage(null)}
        >
          {message.error ? "!" : "✓"} {message.text}
        </div>
      )}
    </AppContext.Provider>
  );
}
export const useApp = () => useContext(AppContext);
export function useQuery<T = any>(path: string | null) {
  const [data, setData] = useState<T | null>(null),
    [error, setError] = useState(""),
    [loading, setLoading] = useState(true),
    [tick, setTick] = useState(0);
  const { version } = useApp();
  useEffect(() => {
    let active = true;
    if (!path) {
      setLoading(false);
      return;
    }
    setLoading(true);
    setError("");
    api<T>(path)
      .then((d) => {
        if (active) setData(d);
      })
      .catch((e) => {
        if (active) setError(e.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [path, tick, version]);
  return { data, error, loading, reload: () => setTick((t) => t + 1) };
}
