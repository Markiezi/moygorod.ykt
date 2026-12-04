import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';
import PrivacyNotice from '../PrivacyNotice';

export default function Profile() {
  const { t } = useLang();
  const { user, updateProfile, logout } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ name: user?.name || '', age: user?.age || '' });
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    setForm({ name: user?.name || '', age: user?.age || '' });
  }, [user?.name, user?.age]);

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function submit(event) {
    event.preventDefault();
    setSaving(true);
    setError('');
    setNotice('');
    try {
      const response = await api('/me/profile', {
        method: 'PATCH',
        body: { name: form.name.trim(), age: Number(form.age) },
      });
      updateProfile(response.user);
      setNotice(t.profileSaved);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setSaving(false);
    }
  }

  async function signOut() {
    await logout();
    navigate('/');
  }

  if (!user) {
    return (
      <div className="frame page-wrap profile-page">
        <header className="page-head">
          <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.profile}</p>
          <h1>{t.profileTitle}</h1>
        </header>
        <p className="hint"><Link to="/login">{t.login}</Link></p>
      </div>
    );
  }

  return (
    <div className="frame page-wrap profile-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.profile}</p>
        <h1>{t.profileTitle}</h1>
        <p className="lede">{t.profileLead}</p>
      </header>
      <form className="panel form-card profile-card" onSubmit={submit}>
        {user.identity_provider === 'gosuslugi_demo' && (
          <p className="demo-notice" role="status">{t.gosuslugiDemoProfile}</p>
        )}
        <PrivacyNotice purpose="profile" />
        <label>
          {t.fullName}
          <input name="name" value={form.name} onChange={update} autoComplete="name" required maxLength={255} />
        </label>
        <label>
          {t.age}
          <input name="age" type="number" value={form.age} onChange={update} min="1" max="120" required />
        </label>
        <label>
          {t.email}
          <input value={user.email} type="email" readOnly />
        </label>
        {error && <p className="form-error" role="alert">{error}</p>}
        {notice && <p className="hint success-text" role="status">{notice}</p>}
        <div className="profile-actions">
          <button className="btn primary" type="submit" disabled={saving}>{saving ? t.loading : t.saveProfile}</button>
          <button className="btn ghost" type="button" onClick={signOut}>{t.logout}</button>
        </div>
      </form>
      <section className="panel profile-payment-card">
        <h2>{t.demoCardTitle}</h2>
        {user.demo_card ? (
          <p className="bound-demo-card">
            <span className={`card-brand card-brand-${user.demo_card.brand}`}>{user.demo_card.brand.toUpperCase()}</span>
            <span>•••• {user.demo_card.last_four}</span>
          </p>
        ) : (
          <p className="hint">{t.demoCardNotBound}</p>
        )}
        <Link className="btn ghost" to="/fundraising">{t.manageDemoCard}</Link>
      </section>
    </div>
  );
}
