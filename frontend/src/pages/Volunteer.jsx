import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';
import PrivacyNotice from '../PrivacyNotice';

export default function Volunteer() {
  const { t } = useLang();
  const { user, ready } = useAuth();
  const [signups, setSignups] = useState([]);
  const [selectedActivity, setSelectedActivity] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [success, setSuccess] = useState('');

  useEffect(() => {
    if (!ready || !user) {
      setSignups([]);
      return undefined;
    }

    let active = true;
    api('/me/volunteers')
      .then((response) => active && setSignups(response.data || []))
      .catch((requestError) => active && setError(errorText(requestError)));

    return () => {
      active = false;
    };
  }, [ready, user?.email]);

  async function confirmResponse() {
    setLoading(true);
    setError('');
    try {
      const response = await api('/me/volunteers', {
        method: 'POST',
        body: { activity: selectedActivity, consent: true },
      });
      setSignups((current) => [
        ...current.filter((signup) => signup.activity !== response.data.activity),
        response.data,
      ]);
      setSelectedActivity('');
      setSuccess(t.volunteerThanks);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setLoading(false);
    }
  }

  const profileComplete = Boolean(user?.name && user?.age !== null && user?.age !== undefined);
  const selectedOpportunity = t.volunteerCards.find(([, , , activity]) => activity === selectedActivity);

  return (
    <div className="frame page-wrap volunteer-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.volunteer}</p>
        <h1>{t.volunteerTitle}</h1>
        <p className="lede">{t.volunteerLead}</p>
      </header>
      {success && <p className="hint success-text volunteer-success" role="status">{success}</p>}
      {error && !selectedActivity && <p className="form-error" role="alert">{error}</p>}
      <section className="volunteer-opportunities" aria-label={t.volunteerTitle}>
        {t.volunteerCards.map(([index, title, caption, activity]) => {
          const alreadyResponded = signups.some((signup) => signup.activity === activity);

          return (
            <article className="volunteer-opportunity" key={activity}>
              <span className="index">{index}</span>
              <h2>{title}</h2>
              <p>{caption}</p>
              {!user ? (
                <Link className="btn primary" to="/login?next=%2Fvolunteer">{t.volunteerLoginRequired}</Link>
              ) : alreadyResponded ? (
                <span className="volunteer-status">{t.volunteerResponded}</span>
              ) : !profileComplete ? (
                <Link className="btn primary" to="/profile">{t.volunteerProfileLink}</Link>
              ) : (
                <button
                  type="button"
                  className="btn primary"
                  onClick={() => { setSelectedActivity(activity); setError(''); }}
                >
                  {t.volunteerRespond}
                </button>
              )}
            </article>
          );
        })}
      </section>

      {selectedActivity && selectedOpportunity && user && (
        <div
          className="volunteer-modal-backdrop"
          role="presentation"
          onMouseDown={(event) => {
            if (event.target === event.currentTarget && !loading) setSelectedActivity('');
          }}
        >
          <section className="volunteer-modal" role="dialog" aria-modal="true" aria-labelledby="volunteer-consent-title">
            <button
              type="button"
              className="volunteer-modal-close"
              aria-label={t.volunteerCancel}
              onClick={() => setSelectedActivity('')}
              disabled={loading}
            >
              ×
            </button>
            <span className="index">{selectedOpportunity[0]}</span>
            <h2 id="volunteer-consent-title">{t.volunteerConsentTitle}</h2>
            <p className="volunteer-modal-opportunity">{selectedOpportunity[1]}</p>
            <PrivacyNotice purpose="volunteer" />
            <p>{t.volunteerConsentText}</p>
            <dl className="volunteer-shared-data">
              <div><dt>{t.fullName}</dt><dd>{user.name}</dd></div>
              <div><dt>{t.age}</dt><dd>{user.age}</dd></div>
              <div><dt>{t.email}</dt><dd>{user.email}</dd></div>
            </dl>
            {error && <p className="form-error" role="alert">{error}</p>}
            <div className="profile-actions">
              <button type="button" className="btn primary" onClick={confirmResponse} disabled={loading}>
                {loading ? t.loading : t.volunteerConsentConfirm}
              </button>
              <button type="button" className="btn ghost" onClick={() => setSelectedActivity('')} disabled={loading}>
                {t.volunteerCancel}
              </button>
            </div>
          </section>
        </div>
      )}
    </div>
  );
}
