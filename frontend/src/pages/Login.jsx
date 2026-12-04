import { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';
import PrivacyNotice from '../PrivacyNotice';

export default function Login() {
  const { t } = useLang();
  const { login, register, loginWithGosuslugiDemo } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const [mode, setMode] = useState('login');
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' });
  const [error, setError] = useState('');
  const [demoLoading, setDemoLoading] = useState(false);

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function submit(event) {
    event.preventDefault();
    setError('');
    try {
      if (mode === 'login') await login({ email: form.email, password: form.password });
      else await register(form);
      navigate(params.get('next') || '/');
    } catch (err) {
      setError(errorText(err));
    }
  }

  async function demoLogin() {
    setDemoLoading(true);
    setError('');
    try {
      await loginWithGosuslugiDemo();
      navigate(params.get('next') || '/profile');
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setDemoLoading(false);
    }
  }

  return (
    <div className="frame page-wrap auth-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.login}</p>
        <h1>{mode === 'login' ? t.loginTitle : t.createAccount}</h1>
        <p className="lede">{t.loginLead}</p>
      </header>
      <form className="panel form-card login-card" onSubmit={submit}>
        <PrivacyNotice purpose={mode === 'register' ? 'account' : 'login'} />
        {mode === 'register' && (
          <label>{t.name}<input name="name" value={form.name} onChange={update} required /></label>
        )}
        <label>{t.email}<input name="email" type="email" value={form.email} onChange={update} required /></label>
        <label>{t.password}<input name="password" type="password" value={form.password} onChange={update} required minLength={8} /></label>
        {mode === 'register' && (
          <label>{t.passwordAgain}<input name="password_confirmation" type="password" value={form.password_confirmation} onChange={update} required /></label>
        )}
        {error && <p className="form-error">{error}</p>}
        <button className="btn primary send" type="submit">{mode === 'login' ? t.login : t.register}</button>
        {mode === 'login' && (
          <button className="btn gosuslugi-demo" type="button" onClick={demoLogin} disabled={demoLoading}>
            {demoLoading ? t.loading : t.gosuslugiDemoLogin}
          </button>
        )}
        {mode === 'login' && <Link className="text-button" to="/forgot-password">{t.forgotPassword}</Link>}
        <button
          className="text-button"
          type="button"
          onClick={() => { setMode(mode === 'login' ? 'register' : 'login'); setError(''); }}
        >
          {mode === 'login' ? `${t.noAccount} ${t.register}` : `${t.hasAccount} ${t.login}`}
        </button>
      </form>
    </div>
  );
}
