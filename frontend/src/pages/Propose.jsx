import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import DiamondBalance from '../DiamondBalance';
import { useLang } from '../lang';
import PrivacyNotice from '../PrivacyNotice';

const DRAFT_KEY = 'moygorod_proposal_draft';
const empty = { title: '', category: '', place: '', body: '' };

export default function Propose() {
  const { t } = useLang();
  const { user, ready } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState(empty);
  const [files, setFiles] = useState([]);
  const [similar, setSimilar] = useState([]);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [sent, setSent] = useState(false);
  const [proposals, setProposals] = useState([]);
  const [editingId, setEditingId] = useState(null);

  useEffect(() => {
    const saved = sessionStorage.getItem(DRAFT_KEY);
    if (saved) setForm({ ...empty, ...JSON.parse(saved) });
  }, []);

  useEffect(() => {
    if (!ready || !user) {
      setProposals([]);
      return undefined;
    }

    let active = true;
    api('/me/proposals')
      .then((response) => active && setProposals(response.data || []))
      .catch((requestError) => active && setError(errorText(requestError)));

    return () => {
      active = false;
    };
  }, [ready, user?.name]);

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

  function formData() {
    const body = new FormData();
    body.set('title', form.title);
    body.set('category', form.category);
    body.set('place', form.place);
    body.set('body', form.body);
    files.forEach((file) => body.append('photos[]', file));
    return body;
  }

  function validDraft() {
    if (!form.title.trim() || !form.category || !form.body.trim()) {
      setError(t.draftNeedsFields);
      return false;
    }
    return true;
  }

  async function saveDraft() {
    setError('');
    if (!validDraft()) return;
    if (!user) {
      sessionStorage.setItem(DRAFT_KEY, JSON.stringify(form));
      navigate('/login?next=/propose');
      return;
    }

    try {
      const body = formData();
      if (editingId) {
        body.set('_method', 'PATCH');
      }
      const response = await api(editingId ? `/me/proposals/${editingId}` : '/proposals/drafts', {
        method: 'POST',
        form: body,
      });
      const proposal = response.data || response;
      setEditingId(proposal.id);
      setProposals((current) => [proposal, ...current.filter((item) => item.id !== proposal.id)]);
      setNotice(t.draftSaved);
    } catch (requestError) {
      setError(errorText(requestError));
    }
  }

  async function submit(event) {
    event.preventDefault();
    sessionStorage.setItem(DRAFT_KEY, JSON.stringify(form));
    if (!user) {
      navigate('/login?next=/propose');
      return;
    }
    setError('');
    try {
      if (editingId) {
        const body = formData();
        body.set('_method', 'PATCH');
        await api(`/me/proposals/${editingId}`, { method: 'POST', form: body });
        await api(`/me/proposals/${editingId}/submit`, { method: 'POST' });
        setProposals((current) => current.map((proposal) => (
          proposal.id === editingId ? { ...proposal, ...form, status: 'pending', moderation_note: null } : proposal
        )));
        setEditingId(null);
      } else {
        const proposal = await api('/proposals', { method: 'POST', form: formData() });
        setProposals((current) => [proposal, ...current]);
      }
      sessionStorage.removeItem(DRAFT_KEY);
      setSent(true);
    } catch (err) {
      setError(errorText(err));
    }
  }

  function editProposal(proposal) {
    setEditingId(proposal.id);
    setForm({
      title: proposal.title,
      category: proposal.category,
      place: proposal.place || '',
      body: proposal.body,
    });
    setFiles([]);
    setNotice('');
    setError('');
    setSent(false);
  }

  const statusText = {
    draft: t.statusDraft,
    pending: t.statusPending,
    revision_requested: t.statusRevision,
    approved: t.statusApproved,
    rejected: t.statusRejected,
  };

  return (
    <div className="frame page-wrap propose-page">
      <header className="page-head with-diamond-balance">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.proposeCrumb}</p>
        <DiamondBalance />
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
              <PrivacyNotice purpose="proposal" />
              <div className="form-title">
                <h2>{editingId ? t.editProposal : t.newInitiative}</h2>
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
              {notice && <p className="hint success-text" role="status">{notice}</p>}
              {similar.length > 0 && (
                <div className="similar">
                  <p>{t.similarTitle}</p>
                  <ul>{similar.map((item) => <li key={item.id}>{item.title}</li>)}</ul>
                </div>
              )}
              <div className="submit-row">
                <button className="btn primary send" type="submit">
                  {editingId ? t.submitDraft : user ? t.submitForReview : t.loginAndSend}
                </button>
                {user && <button className="btn ghost" type="button" onClick={saveDraft}>{t.saveDraft}</button>}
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
      {user && proposals.length > 0 && (
        <section className="my-proposals">
          <h2>{t.myProposals}</h2>
          <div className="moderation-list">
            {proposals.map((proposal) => (
              <article className="panel moderation-card" key={proposal.id}>
                <p className="meta">{statusText[proposal.status] || proposal.status}</p>
                <h3>{proposal.title}</h3>
                {proposal.moderation_note && <p className="hint">{t.reviewNote}: {proposal.moderation_note}</p>}
                {proposal.status === 'approved' && <p className="hint">{t.readonlyApproved}</p>}
                {['draft', 'revision_requested'].includes(proposal.status) && (
                  <button type="button" className="btn ghost" onClick={() => editProposal(proposal)}>{t.editProposal}</button>
                )}
              </article>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
