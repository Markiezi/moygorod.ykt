import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import PrivacyNotice from '../PrivacyNotice';
import { useLang } from '../lang';

export default function ForgotPassword() {
  const { t } = useLang();
  const [email, setEmail] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  async function submit(event) {
    event.preventDefault();
    setMessage('');
    setError('');
    try {
      await api('/forgot-password', { method: 'POST', body: { email } });
      setMessage(t.resetLinkSent);
    } catch (requestError) {
      setError(errorText(requestError));
    }
  }

  return (
    <div className="frame page-wrap auth-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/login">{t.login}</Link> <span>/</span> {t.forgotPassword}</p>
        <h1>{t.forgotPassword}</h1>
        <p className="lede">{t.forgotPasswordLead}</p>
      </header>
      <form className="panel form-card login-card" onSubmit={submit}>
        <PrivacyNotice purpose="password" />
        <label>{t.email}<input name="email" type="email" value={email} onChange={(event) => setEmail(event.target.value)} required /></label>
        {message && <p className="hint success-text" role="status">{message}</p>}
        {error && <p className="form-error" role="alert">{error}</p>}
        <button className="btn primary send" type="submit">{t.sendResetLink}</button>
        <Link className="text-button" to="/login">{t.backToLogin}</Link>
      </form>
    </div>
  );
}
