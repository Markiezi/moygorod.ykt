import { useEffect, useState } from 'react';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';

const sections = ['proposals', 'volunteers', 'districts'];

export default function Moderation() {
  const { user, ready } = useAuth();
  const { t, text } = useLang();
  const [section, setSection] = useState('proposals');
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [busy, setBusy] = useState(false);
  const [notes, setNotes] = useState({});
  const [districtForm, setDistrictForm] = useState({ slug: '', name_ru: '', name_sah: '' });

  useEffect(() => {
    if (!ready || !['moderator', 'admin'].includes(user?.role)) return undefined;

    setError('');
    setItems([]);
    setLoading(true);
    const endpoint = section === 'districts'
      ? '/moderation/districts'
      : `/moderation/${section}`;

    let active = true;
    api(endpoint)
      .then((response) => active && setItems(response.data || []))
      .catch((requestError) => active && setError(errorText(requestError)))
      .finally(() => active && setLoading(false));

    return () => {
      active = false;
    };
  }, [section, user?.role, ready]);

  async function review(item, status) {
    setBusy(true);
    setError('');
    try {
      const endpoint = section === 'proposals' ? 'proposals' : 'volunteers';
      await api(`/moderation/${endpoint}/${item.id}/review`, {
        method: 'PATCH',
        body: { status, note: notes[item.id] || '' },
      });
      setItems((current) => current.filter((entry) => entry.id !== item.id));
      setNotice(section === 'proposals' && status === 'approved' ? t.proposalPublished : t.reviewSaved);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setBusy(false);
    }
  }

  async function saveDistrict(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      const response = await api('/moderation/districts', { method: 'POST', body: districtForm });
      setItems((current) => [...current, response.data]);
      setDistrictForm({ slug: '', name_ru: '', name_sah: '' });
      setNotice(t.districtSaved);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setBusy(false);
    }
  }

  async function toggleDistrict(district) {
    setBusy(true);
    setError('');
    try {
      const response = await api(`/moderation/districts/${district.id}`, {
        method: 'PATCH',
        body: { ...district, is_active: !district.is_active },
      });
      setItems((current) => current.map((item) => item.id === district.id ? response.data : item));
      setNotice(t.districtSaved);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setBusy(false);
    }
  }

  if (!ready) {
    return <div className="frame page-wrap"><p className="quiet" role="status">{t.loading}</p></div>;
  }

  if (!['moderator', 'admin'].includes(user?.role)) {
    return <div className="frame page-wrap"><p className="form-error" role="alert">{t.moderationForbidden}</p></div>;
  }

  return (
    <div className="frame page-wrap moderation-page">
      <header className="page-head">
        <h1>{t.moderationTitle}</h1>
        <p className="lede">{t.moderationLead}</p>
      </header>
      <div className="moderation-tabs" role="tablist" aria-label={t.moderationTitle}>
        {sections.map((name) => (
          <button
            type="button"
            role="tab"
            aria-selected={section === name}
            className={section === name ? 'btn primary' : 'btn ghost'}
            key={name}
            onClick={() => { setSection(name); setNotice(''); }}
          >
            {t[name]}
          </button>
        ))}
      </div>
      {error && <p className="form-error" role="alert">{error}</p>}
      {notice && <p className="hint success-text" role="status">{notice}</p>}

      {section === 'districts' ? (
        <section className="moderation-content">
          <form className="panel form-card district-form" onSubmit={saveDistrict}>
            <h2>{t.createDistrict}</h2>
            <label>{t.districtSlug}<input value={districtForm.slug} onChange={(event) => setDistrictForm({ ...districtForm, slug: event.target.value })} required /></label>
            <label>{t.districtNameRu}<input value={districtForm.name_ru} onChange={(event) => setDistrictForm({ ...districtForm, name_ru: event.target.value })} required /></label>
            <label>{t.districtNameSah}<input value={districtForm.name_sah} onChange={(event) => setDistrictForm({ ...districtForm, name_sah: event.target.value })} required /></label>
            <button type="submit" className="btn primary" disabled={busy}>{t.createDistrict}</button>
          </form>
          <div className="moderation-list">
            {loading && <p className="quiet" role="status">{t.loading}</p>}
            {items.map((district) => (
              <article className="panel moderation-card" key={district.id}>
                <h2>{text(district.name)}</h2>
                <p>{district.slug}</p>
                <button type="button" className="btn ghost" onClick={() => toggleDistrict(district)} disabled={busy}>
                  {district.is_active ? t.disableDistrict : t.activateDistrict}
                </button>
              </article>
            ))}
          </div>
        </section>
      ) : (
        <div className="moderation-list">
          {loading && <p className="quiet" role="status">{t.loading}</p>}
          {!loading && items.map((item) => (
            <article className="panel moderation-card" key={item.id}>
              {section === 'proposals' ? (
                <>
                  <p className="meta">{item.category} · {item.district?.name_ru || t.allDistricts}</p>
                  <h2>{item.title}</h2>
                  <p>{item.body}</p>
                  <p className="hint">{item.user?.name} · {item.user?.email}</p>
                  <p className="hint">{t.categorySuggestion}: {item.ai_suggested_category || t.noSuggestion}</p>
                  {item.photos?.length > 0 && <ul>{item.photos.map((photo) => <li key={photo.id}>{photo.path}</li>)}</ul>}
                </>
              ) : (
                <>
                  <p className="meta">{item.district?.name_ru || t.allDistricts}</p>
                  <h2>{item.name}</h2>
                  <p>{item.message}</p>
                  <p className="hint">{item.email}</p>
                </>
              )}
              <label className="moderation-note">
                {t.reviewNote}
                <textarea
                  value={notes[item.id] || ''}
                  onChange={(event) => setNotes((current) => ({ ...current, [item.id]: event.target.value }))}
                  maxLength={2000}
                />
              </label>
              <div className="moderation-actions">
                <button type="button" className="btn primary" onClick={() => review(item, 'approved')} disabled={busy}>{t.approve}</button>
                <button type="button" className="btn ghost" onClick={() => review(item, 'rejected')} disabled={busy}>{t.reject}</button>
              </div>
            </article>
          ))}
          {!loading && !error && items.length === 0 && <p className="quiet">{t.noPending}</p>}
        </div>
      )}
    </div>
  );
}
