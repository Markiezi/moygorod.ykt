import { useState } from 'react';
import { api, errorText } from '../api';
import { useDistricts } from '../districts';
import { useLang } from '../lang';
import PrivacyNotice from '../PrivacyNotice';

export default function Volunteer() {
  const { t, text } = useLang();
  const { districts } = useDistricts();
  const [form, setForm] = useState({ name: '', email: '', message: '', district_id: '' });
  const [error, setError] = useState('');
  const [sent, setSent] = useState(false);

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function submit(event) {
    event.preventDefault();
    setError('');
    try {
      await api('/volunteers', { method: 'POST', body: form });
      setSent(true);
    } catch (err) {
      setError(errorText(err));
    }
  }

  return (
    <div className="frame page-wrap">
      <header className="page-head">
        <p className="crumbs">{t.home} <span>/</span> {t.volunteer}</p>
        <h1>{t.volunteerTitle}</h1>
        <p className="lede">{t.volunteerLead}</p>
      </header>
      <section className="action-grid">
        {t.volunteerCards.map(([index, title, caption]) => (
          <article className="action-card" key={index}>
            <span className="index">{index}</span>
            <h3>{title}</h3>
            <p>{caption}</p>
          </article>
        ))}
      </section>
      <form className="panel form-card volunteer-form" onSubmit={submit}>
        <h2>{t.volunteerForm}</h2>
        <PrivacyNotice purpose="volunteer" />
        {sent ? <p className="hint success-text">{t.volunteerThanks}</p> : (
          <>
            <div className="field-row">
              <label>{t.name}<input name="name" value={form.name} onChange={update} required /></label>
              <label>{t.email}<input name="email" type="email" value={form.email} onChange={update} required /></label>
            </div>
            <label>
              {t.optionalDistrict}
              <select name="district_id" value={form.district_id} onChange={update}>
                <option value="">{t.allDistricts}</option>
                {districts.map((district) => <option key={district.id} value={district.id}>{text(district.name)}</option>)}
              </select>
            </label>
            <label>{t.message}<textarea name="message" value={form.message} onChange={update} required /></label>
            {error && <p className="form-error">{error}</p>}
            <button className="btn primary send" type="submit">{t.volunteerSend}</button>
          </>
        )}
      </form>
    </div>
  );
}
