import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';

const DRAFT_KEY = 'moygorod_proposal_draft';
const empty = { title: '', category: '', place: '', body: '' };

export default function Propose() {
  const { t } = useLang();
  const { user } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState(empty);
  const [files, setFiles] = useState([]);
  const [similar, setSimilar] = useState([]);
  const [error, setError] = useState('');
  const [sent, setSent] = useState(false);

  useEffect(() => {
    const saved = sessionStorage.getItem(DRAFT_KEY);
    if (saved) setForm({ ...empty, ...JSON.parse(saved) });
  }, []);

  useEffect(() => {
    if (form.title.trim().length < 3) {
      setSimilar([]);
      return undefined;
    }
    const timer = setTimeout(() => {
      api(`/proposals?q=${encodeURIComponent(form.title.trim())}`)
        .then((data) => setSimilar(data.data || []))
        .catch(() => setSimilar([]));
    }, 300);
    return () => clearTimeout(timer);
  }, [form.title]);

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function submit(event) {
    event.preventDefault();
    sessionStorage.setItem(DRAFT_KEY, JSON.stringify(form));
    if (!user) {
      navigate('/login?next=/propose');
      return;
    }
    setError('');
    const body = new FormData();
    body.set('title', form.title);
    body.set('category', form.category);
    body.set('place', form.place);
    body.set('body', form.body);
    files.forEach((file) => body.append('photos[]', file));
    try {
      await api('/proposals', { method: 'POST', form: body });
      sessionStorage.removeItem(DRAFT_KEY);
      setSent(true);
    } catch (err) {
      setError(errorText(err));
    }
  }

  return (
    <div className="frame page-wrap">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.proposeCrumb}</p>
        <h1>{t.proposeTitle}</h1>
        <p className="lede">{t.proposeLead}</p>
      </header>
      <div className="split propose-split">
        <form className="panel form-card" onSubmit={submit}>
          {sent ? (
            <div className="sent">
              <h2>{t.sentTitle}</h2>
              <p>{t.sentText}</p>
              <button type="button" className="btn primary" onClick={() => { setSent(false); setForm(empty); setFiles([]); }}>{t.another}</button>
            </div>
          ) : (
            <>
              <div className="form-title">
                <h2>{t.newInitiative}</h2>
                <span>{t.required}</span>
              </div>
              <div className="field-row">
                <label>
                  {t.titleLabel}
                  <input name="title" value={form.title} onChange={update} placeholder={t.titlePlaceholder} required />
                </label>
                <label>
                  {t.categoryLabel}
                  <select name="category" value={form.category} onChange={update} required>
                    <option value="">{t.categoryPlaceholder}</option>
                    {Object.entries(t.categories).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                  </select>
                </label>
              </div>
              <label>
                {t.placeLabel}
                <input name="place" value={form.place} onChange={update} placeholder={t.placePlaceholder} />
              </label>
              <label>
                {t.bodyLabel}
                <textarea name="body" value={form.body} onChange={update} placeholder={t.bodyPlaceholder} required />
              </label>
              <p className="hint">{t.bodyHint}</p>
              <label className="attach">
                <input type="file" accept="image/*" multiple hidden onChange={(event) => setFiles([...event.target.files].slice(0, 4))} />
                <strong>{t.addPhotos}</strong>
                <span>{files.length ? files.map((file) => file.name).join(', ') : t.photosHint}</span>
              </label>
              {!user && <p className="account-note">{t.loginRequired}</p>}
              {error && <p className="form-error">{error}</p>}
              {similar.length > 0 && (
                <div className="similar">
                  <p>{t.similarTitle}</p>
                  <ul>{similar.map((item) => <li key={item.id}>{item.title}</li>)}</ul>
                </div>
              )}
              <div className="submit-row">
                <button className="btn primary send" type="submit">{user ? t.send : t.loginAndSend}</button>
                <span>{t.checkSimilar}</span>
              </div>
            </>
          )}
        </form>
        <aside className="side-stack">
          <section className="guide">
            <h2>{t.guideTitle1}<br />{t.guideTitle2}</h2>
            {t.guides.map(([index, title, caption]) => (
              <div className="guide-item" key={index}>
                <span>{index}</span>
                <div>
                  <strong>{title}</strong>
                  <p>{caption}</p>
                </div>
              </div>
            ))}
          </section>
          <section className="panel maybe">
            <h2>{t.maybeTitle1}<br />{t.maybeTitle2}</h2>
            <p>{t.maybeText}</p>
            <Link to="/votes">{t.toVotes}</Link>
          </section>
        </aside>
      </div>
    </div>
  );
}
