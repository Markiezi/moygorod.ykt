import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import { Artwork } from '../art';
import { useAuth } from '../auth';
import { useLang } from '../lang';

const amounts = [250, 500, 1000, 2500];

function formatRubles(value) {
  return new Intl.NumberFormat('ru-RU', {
    style: 'currency',
    currency: 'RUB',
    maximumFractionDigits: 0,
  }).format(value);
}

export default function Fundraising() {
  const { t } = useLang();
  const { user, updateDemoCard } = useAuth();
  const [campaign, setCampaign] = useState({ goal: 1000000, raised: 0, donations_count: 0, demo_enabled: false });
  const [brand, setBrand] = useState('mir');
  const [lastFour, setLastFour] = useState('');
  const [amount, setAmount] = useState('1000');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    let active = true;
    api('/fundraising')
      .then((response) => active && setCampaign(response))
      .catch((requestError) => active && setError(errorText(requestError)));

    return () => {
      active = false;
    };
  }, []);

  async function bindCard(event) {
    event.preventDefault();
    setLoading(true);
    setError('');
    setNotice('');
    try {
      const response = await api('/me/demo-card', {
        method: 'PUT',
        body: { brand, last_four: lastFour },
      });
      updateDemoCard(response.demo_card);
      setLastFour('');
      setNotice(t.demoCardBound);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setLoading(false);
    }
  }

  async function donate(event) {
    event.preventDefault();
    setLoading(true);
    setError('');
    setNotice('');
    try {
      const response = await api('/fundraising/donations', {
        method: 'POST',
        body: { amount: Number(amount) },
      });
      setCampaign((current) => ({ ...current, ...response.campaign }));
      setNotice(t.fundraisingThanks);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setLoading(false);
    }
  }

  const progress = campaign.goal > 0
    ? Math.min(100, Math.round((campaign.raised / campaign.goal) * 100))
    : 0;
  const demoCard = user?.demo_card;

  return (
    <div className="frame page-wrap fundraising-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.fundraising}</p>
        <h1>{t.fundraisingTitle}</h1>
        <p className="lede">{t.fundraisingLead}</p>
      </header>

      <p className="demo-notice fundraising-demo-notice" role="note">{t.fundraisingDemoNotice}</p>
      {!campaign.demo_enabled && <p className="hint">{t.fundraisingDemoDisabled}</p>}
      {error && <p className="form-error" role="alert">{error}</p>}
      {notice && <p className="hint success-text" role="status">{notice}</p>}

      <div className="fundraising-layout">
        <article className="fundraising-campaign">
          <Artwork name="people" width={720} height={250} />
          <div className="fundraising-campaign-content">
            <span className="game-kicker">{t.fundraising}</span>
            <h2>{t.fundraisingProjectTitle}</h2>
            <p>{t.fundraisingProjectText}</p>
            <div className="fundraising-totals">
              <span>{t.fundraisingRaised}<strong>{formatRubles(campaign.raised)}</strong></span>
              <span>{t.fundraisingGoal}<strong>{formatRubles(campaign.goal)}</strong></span>
            </div>
            <div
              className="fundraising-progress"
              role="progressbar"
              aria-label={t.fundraisingRaised}
              aria-valuemin="0"
              aria-valuemax={campaign.goal}
              aria-valuenow={campaign.raised}
            >
              <span style={{ width: `${progress}%` }} />
            </div>
            <p className="fundraising-donors">{progress}% · {campaign.donations_count} {t.fundraisingDonors}</p>
          </div>
        </article>

        <aside className="fundraising-panel">
          {!user ? (
            <div className="fundraising-login">
              <h2>{t.fundraisingDonateTitle}</h2>
              <p>{t.demoCardLogin}</p>
              <Link className="btn primary" to="/login?next=%2Ffundraising">{t.login}</Link>
            </div>
          ) : !campaign.demo_enabled ? (
            <div className="fundraising-login">
              <h2>{t.fundraisingDonateTitle}</h2>
              <p>{t.fundraisingDemoDisabled}</p>
            </div>
          ) : (
            <>
              <h2>{t.demoCardTitle}</h2>
              {demoCard ? (
                <p className="bound-demo-card">
                  <span className={`card-brand card-brand-${demoCard.brand}`}>{demoCard.brand.toUpperCase()}</span>
                  <span>•••• {demoCard.last_four}</span>
                  <strong>{t.demoCardBound}</strong>
                </p>
              ) : (
                <p className="hint">{t.demoCardNotBound}</p>
              )}
              <p className="hint">{t.demoCardBoundNotice}</p>
              <form className="demo-card-form" onSubmit={bindCard}>
                <label>
                  {t.demoCardBrand}
                  <select value={brand} onChange={(event) => setBrand(event.target.value)}>
                    <option value="mir">МИР</option>
                    <option value="visa">Visa</option>
                    <option value="mastercard">Mastercard</option>
                  </select>
                </label>
                <label>
                  {t.demoCardLastFour}
                  <input
                    inputMode="numeric"
                    autoComplete="off"
                    pattern="[0-9]{4}"
                    maxLength={4}
                    value={lastFour}
                    onChange={(event) => setLastFour(event.target.value.replace(/\D/g, '').slice(0, 4))}
                    required
                  />
                </label>
                <button className="btn ghost" type="submit" disabled={loading || !campaign.demo_enabled}>
                  {demoCard ? t.demoCardBindAgain : t.demoCardBind}
                </button>
              </form>

              <form className="fundraising-donate-form" onSubmit={donate}>
                <h2>{t.fundraisingDonateTitle}</h2>
                <div className="donation-amounts" aria-label={t.fundraisingAmount}>
                  {amounts.map((quickAmount) => (
                    <button
                      type="button"
                      key={quickAmount}
                      className={Number(amount) === quickAmount ? 'donation-amount selected' : 'donation-amount'}
                      onClick={() => setAmount(String(quickAmount))}
                    >
                      {formatRubles(quickAmount)}
                    </button>
                  ))}
                </div>
                <label>
                  {t.fundraisingAmount}
                  <input
                    type="number"
                    min="100"
                    max="100000"
                    step="100"
                    value={amount}
                    onChange={(event) => setAmount(event.target.value)}
                    required
                  />
                </label>
                <button className="btn primary wide" type="submit" disabled={loading || !demoCard || !campaign.demo_enabled}>
                  {loading ? t.loading : t.fundraisingDonate}
                </button>
              </form>
            </>
          )}
        </aside>
      </div>
    </div>
  );
}
