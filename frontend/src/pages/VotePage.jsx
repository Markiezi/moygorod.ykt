import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { api, errorText, formatDate } from '../api';
import { Artwork } from '../art';
import { useAuth } from '../auth';
import { useLang } from '../lang';

const choices = ['support', 'against', 'abstain'];
const colors = { support: '#34c759', against: '#ff383c', abstain: '#b7c0ca' };

export default function VotePage() {
  const { slug } = useParams();
  const { t, text } = useLang();
  const { user } = useAuth();
  const [item, setItem] = useState(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  useEffect(() => {
    setItem(null);
    setError('');
    api(`/initiatives/${slug}`)
      .then(setItem)
      .catch(() => setError(t.loadError));
  }, [slug, t.loadError]);

  async function vote(choice) {
    setNotice('');
    setError('');
    try {
      const next = await api(`/initiatives/${slug}/ballots`, { method: 'POST', body: { choice } });
      setItem(next);
      setNotice(t.voteSaved);
    } catch (err) {
      setError(errorText(err));
    }
  }

  if (!item && !error) return <div className="frame page-wrap"><p className="lede">{t.loading}</p></div>;
  if (!item) return <div className="frame page-wrap"><p className="form-error">{error}</p></div>;

  const closed = item.status === 'closed';
  const steps = closed ? t.progress : t.activeProgress;
  const current = closed ? 1 : 0;
  const rows = [
    ['support', t.support, item.support],
    ['against', t.against, item.against],
    ['abstain', t.abstain, item.abstain],
  ];

  return (
    <div className="frame page-wrap">
      <header className="page-head">
        <p className="crumbs">
          <Link to="/">{t.home}</Link> <span>/</span> <Link to="/votes">{t.votes}</Link> <span>/</span> {t.resultsCrumb}
        </p>
        <h1>{text(item.title)}</h1>
        <p className="lede">{closed ? t.closedBadge : t.activeBadge}{item.closed_on ? ` · ${formatDate(item.closed_on)}` : ''}</p>
      </header>
      <div className="split">
        <section className="panel results">
          <span className={closed ? 'badge success' : 'badge open'}>{closed ? t.closedBadge : t.activeBadge}</span>
          <h2>{t.residentsChoice}</h2>
          <p className="quiet">{t.resultsLead}</p>
          {rows.map(([key, label, value]) => (
            <div className="result-row" key={key}>
              <div className="result-label">
                <span>{label}</span>
                <strong>{value}%</strong>
              </div>
              <div className="track"><span style={{ width: `${value}%`, background: colors[key] }} /></div>
            </div>
          ))}
          {closed ? (
            <div className="review">
              <strong>{t.reviewTitle}</strong>
              <p>{t.reviewText}</p>
            </div>
          ) : (
            <div className="vote-box">
              <p>{t.yourVote}</p>
              <div className="vote-actions">
                {choices.map((choice) => (
                  <button
                    key={choice}
                    type="button"
                    className={item.my_choice === choice ? 'btn primary' : 'btn ghost'}
                    onClick={() => vote(choice)}
                    disabled={!user}
                  >
                    {choice === 'support' ? t.support : choice === 'against' ? t.against : t.abstain}
                  </button>
                ))}
              </div>
              {!user && <p className="hint"><Link to={`/login?next=/votes/${item.slug}`}>{t.loginToVote}</Link></p>}
              {notice && <p className="hint success-text">{notice}</p>}
              {error && <p className="form-error">{error}</p>}
            </div>
          )}
        </section>
        <aside className="side-stack">
          <Artwork name={item.image} width={294} height={176} />
          <section className="panel steps">
            <h2>{t.whatNext}</h2>
            {steps.map(([title, caption], index) => (
              <div className="step" key={title}>
                <span className={index === current ? 'step-no current' : 'step-no'}>{String(index + 1).padStart(2, '0')}</span>
                <div>
                  <strong>{title}</strong>
                  <p>{caption}</p>
                </div>
              </div>
            ))}
          </section>
        </aside>
      </div>
      <Link className="back-link" to="/votes">{t.backToVotes}</Link>
    </div>
  );
}
