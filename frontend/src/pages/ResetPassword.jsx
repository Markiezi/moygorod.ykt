import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { api, errorText } from '../api';
import PrivacyNotice from '../PrivacyNotice';
import { useLang } from '../lang';

export default function ResetPassword() {
  const { t } = useLang();
  const [params] = useSearchParams();
  const [form, setForm] = useState({
    email: params.get('email') || '',
    token: params.get('token') || '',
    password: '',
    password_confirmation: '',
  });
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function submit(event) {
    event.preventDefault();
    setMessage('');
    setError('');
    try {
      const response = await api('/reset-password', { method: 'POST', body: form });
      setMessage(response.message);
    } catch (requestError) {
      setError(errorText(requestError));
    }
  }

  return (
    <div className="frame page-wrap auth-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/login">{t.login}</Link> <span>/</span> {t.resetPassword}</p>
        <h1>{t.resetPassword}</h1>
        <p className="lede">{t.resetPasswordLead}</p>
      </header>
      <form className="panel form-card login-card" onSubmit={submit}>
        <PrivacyNotice purpose="password" />
        <label>{t.email}<input name="email" type="email" value={form.email} onChange={update} required /></label>
        <label>{t.newPassword}<input name="password" type="password" value={form.password} onChange={update} minLength={8} required /></label>
        <label>{t.passwordAgain}<input name="password_confirmation" type="password" value={form.password_confirmation} onChange={update} minLength={8} required /></label>
        {message && <p className="hint success-text" role="status">{message}</p>}
        {error && <p className="form-error" role="alert">{error}</p>}
        <button className="btn primary send" type="submit">{t.resetPassword}</button>
        <Link className="text-button" to="/login">{t.backToLogin}</Link>
      </form>
    </div>
  );
}
