import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';

const sections = ['proposals', 'volunteers', 'ballots', 'districts'];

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
  const [statusFilter, setStatusFilter] = useState('pending');
  const [initiatives, setInitiatives] = useState([]);
  const [selectedInitiative, setSelectedInitiative] = useState('');
  const [ballotCounts, setBallotCounts] = useState(null);
  const [ballotTotal, setBallotTotal] = useState(null);
  const [districtForm, setDistrictForm] = useState({ slug: '', name_ru: '', name_sah: '' });

  useEffect(() => {
    if (!ready || !['moderator', 'admin'].includes(user?.role) || section === 'ballots') return undefined;

    setError('');
    setItems([]);
    setLoading(true);
    const endpoint = section === 'districts'
      ? '/moderation/districts'
      : `/moderation/${section}?status=${encodeURIComponent(statusFilter)}`;

    let active = true;
    api(endpoint)
      .then((response) => active && setItems(response.data || []))
      .catch((requestError) => active && setError(errorText(requestError)))
      .finally(() => active && setLoading(false));

    return () => {
      active = false;
    };
  }, [section, statusFilter, user?.role, ready]);

  useEffect(() => {
    if (section !== 'ballots') return undefined;
    let active = true;
    setError('');
    setLoading(true);
    api('/initiatives')
      .then((response) => {
        if (!active) return;
        const available = response.data || [];
        setInitiatives(available);
        setSelectedInitiative((current) => current || available[0]?.slug || '');
      })
      .catch((requestError) => active && setError(errorText(requestError)))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [section]);

  useEffect(() => {
    if (section !== 'ballots' || !selectedInitiative) return undefined;
    let active = true;
    setError('');
    setLoading(true);
    setBallotCounts(null);
    setBallotTotal(null);
    api(`/moderation/initiatives/${encodeURIComponent(selectedInitiative)}/ballots`)
      .then((response) => {
        if (!active) return;
        setBallotCounts(response.data);
        setBallotTotal(response.meta.total);
      })
      .catch((requestError) => active && setError(errorText(requestError)))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [section, selectedInitiative]);

  async function review(item, status) {
    if (status === 'revision_requested' && !notes[item.id]?.trim()) {
      setError(t.revisionNoteRequired);
      return;
    }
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
        <p className="crumbs"><Link to="/">{t.home}</Link><span>/</span>{t.moderation}</p>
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
            onClick={() => {
              setSection(name);
              if (name === 'volunteers' && statusFilter === 'revision_requested') setStatusFilter('pending');
              setNotice('');
            }}
          >
            {t[name]}
          </button>
        ))}
      </div>
      {error && <p className="form-error" role="alert">{error}</p>}
      {notice && <p className="hint success-text" role="status">{notice}</p>}

      {['proposals', 'volunteers'].includes(section) && (
        <label className="moderation-filter">
          {t.filterStatus}
          <select value={statusFilter} onChange={(event) => setStatusFilter(event.target.value)}>
            <option value="pending">{t.statusPending}</option>
            {section === 'proposals' && <option value="revision_requested">{t.statusRevision}</option>}
            <option value="approved">{t.statusApproved}</option>
            <option value="rejected">{t.statusRejected}</option>
          </select>
        </label>
      )}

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
      ) : section === 'ballots' ? (
        <section className="moderation-content">
          <label className="moderation-filter">
            {t.ballotsSelect}
            <select value={selectedInitiative} onChange={(event) => setSelectedInitiative(event.target.value)}>
              {initiatives.map((initiative) => (
                <option key={initiative.slug} value={initiative.slug}>{text(initiative.title)}</option>
              ))}
            </select>
          </label>
          {loading && <p className="quiet" role="status">{t.loading}</p>}
          {ballotTotal !== null && <p className="quiet">{t.ballotTotal}: {ballotTotal}</p>}
          <div className="moderation-list">
            {ballotCounts && ballotTotal > 0 && Object.entries({
              support: t.support,
              against: t.against,
              abstain: t.abstain,
            }).map(([choice, label]) => (
              <article className="panel moderation-card ballot-card" key={choice}>
                <h2>{label}</h2>
                <p>{ballotCounts[choice]}</p>
              </article>
            ))}
            {!error && ballotTotal === 0 && selectedInitiative && <p className="quiet">{t.ballotsEmpty}</p>}
          </div>
        </section>
      ) : (
        <div className="moderation-list">
          {loading && <p className="quiet" role="status">{t.loading}</p>}
          {!loading && items.map((item) => (
            <article className="panel moderation-card" key={item.id}>
              {section === 'proposals' ? (
                <>
                  <p className="meta">{t[ statusFilter === 'pending' ? 'statusPending' : statusFilter === 'revision_requested' ? 'statusRevision' : statusFilter === 'approved' ? 'statusApproved' : 'statusRejected' ]}</p>
                  <p className="meta">{item.category} · {item.district?.name_ru || t.allDistricts}</p>
                  <h2>{item.title}</h2>
                  <p>{item.body}</p>
                  {item.possible_duplicate_id && <p className="hint duplicate-warning">{t.possibleDuplicate} · #{item.possible_duplicate_id}</p>}
                  <p className="hint">{item.user?.name} · {item.user?.email}</p>
                  <p className="hint">{t.categorySuggestion}: {item.ai_suggested_category || t.noSuggestion}</p>
                  {item.photos?.length > 0 && <ul>{item.photos.map((photo) => <li key={photo.id}>{photo.path}</li>)}</ul>}
                </>
              ) : (
                <>
                  <p className="meta">{t[statusFilter === 'pending' ? 'statusPending' : statusFilter === 'approved' ? 'statusApproved' : 'statusRejected']}</p>
                  <p className="meta">{item.district?.name_ru || t.allDistricts}</p>
                  <h2>{item.name}</h2>
                  <p>{item.activity ? t.volunteerActivityNames[item.activity] : item.message}</p>
                  {item.age != null && <p className="hint">{t.age}: {item.age}</p>}
                  {item.possible_duplicate_id && <p className="hint duplicate-warning">{t.possibleDuplicate} · #{item.possible_duplicate_id}</p>}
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
              {item.status === 'pending' && (
                <div className="moderation-actions">
                  <button type="button" className="btn primary" onClick={() => review(item, 'approved')} disabled={busy}>{t.approve}</button>
                  {section === 'proposals' && <button type="button" className="btn ghost" onClick={() => review(item, 'revision_requested')} disabled={busy}>{t.requestRevision}</button>}
                  <button type="button" className="btn ghost" onClick={() => review(item, 'rejected')} disabled={busy}>{t.reject}</button>
                </div>
              )}
            </article>
          ))}
          {!loading && !error && items.length === 0 && <p className="quiet">{t.noPending}</p>}
        </div>
      )}
    </div>
  );
}
