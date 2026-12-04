import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import { api, getToken, setToken } from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    if (!getToken()) {
      setReady(true);
      return;
    }
    api('/me')
      .then((data) => setUser(data.user))
      .catch(() => setToken(null))
      .finally(() => setReady(true));
  }, []);

  const value = useMemo(() => ({
    user,
    ready,
    async login(payload) {
      const data = await api('/login', { method: 'POST', body: payload });
      setToken(data.token);
      setUser(data.user);
      return data.user;
    },
    async loginWithGosuslugiDemo() {
      const data = await api('/login/gosuslugi-demo', { method: 'POST' });
      setToken(data.token);
      setUser(data.user);
      return data.user;
    },
    async register(payload) {
      const data = await api('/register', { method: 'POST', body: payload });
      setToken(data.token);
      setUser(data.user);
      return data.user;
    },
    async updateDistrict(districtId) {
      const data = await api('/me/district', {
        method: 'PATCH',
        body: { district_id: districtId },
      });
      setUser((current) => current ? { ...current, district: data.district } : current);
      return data.district;
    },
    updateDiamonds(diamonds) {
      setUser((current) => current ? { ...current, diamonds } : current);
    },
    updateProfile(profile) {
      setUser((current) => current ? { ...current, ...profile } : current);
    },
    updateDemoCard(demoCard) {
      setUser((current) => current ? { ...current, demo_card: demoCard } : current);
    },
    async verifyResidence(reference) {
      const data = await api('/me/residency-verification', {
        method: 'POST',
        body: { reference },
      });
      setUser((current) => current ? { ...current, residency_verified: true, district: data.district } : current);
      return data;
    },
    async logout() {
      try {
        await api('/logout', { method: 'POST' });
      } catch {
        /* token may already be gone */
      }
      setToken(null);
      setUser(null);
    },
  }), [user, ready]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
