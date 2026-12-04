import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import DiamondIcon from '../DiamondIcon';
import { useLang } from '../lang';

export default function BonusShop() {
  const { lang, t } = useLang();
  const { user, ready, updateDiamonds } = useAuth();
  const [sort, setSort] = useState('popular');
  const [redeeming, setRedeeming] = useState('');
  const [codes, setCodes] = useState({});
  const [error, setError] = useState('');
  const offers = sort === 'new' ? [...t.bonusOffers].reverse() : t.bonusOffers;

  async function redeem(offerId) {
    setRedeeming(offerId);
    setError('');
    try {
      const response = await api('/games/bonuses/redeem', {
        method: 'POST',
        body: { offer_id: offerId },
      });
      updateDiamonds(response.diamonds);
      setCodes((current) => ({ ...current, [offerId]: response.code }));
    } catch (requestError) {
      setError(errorText(requestError) || t.loadError);
    } finally {
      setRedeeming('');
    }
  }

  return (
    <div className="frame page-wrap bonus-shop">
      <header className="page-head bonus-heading">
        <div className="bonus-heading-copy">
          <p className="crumbs">
            <Link to="/">{t.home}</Link><span>/</span><Link to="/games">{t.games}</Link><span>/</span>{t.bonusShopTitle}
          </p>
          <h1>{t.bonusShopTitle}</h1>
          <p className="lede">{t.bonusShopLead}</p>
        </div>
        <div className="bonus-controls">
          <Link className="btn ghost" to="/games">{t.miniGames}</Link>
          <a className="bonus-help" href="#bonus-help" aria-label={t.bonusHelp} title={t.bonusHelp}>?</a>
          <div className="bonus-wallet" aria-label={`${t.diamonds}: ${user?.diamonds || 0}`}>
            <strong>{t.diamonds}: {Number(user?.diamonds || 0).toLocaleString('ru-RU')}</strong>
            <DiamondIcon />
          </div>
        </div>
      </header>

      <div className="bonus-section-head">
        <h2>{t.bonusAllOffers}</h2>
        <label className="bonus-sort">
          <span className="visually-hidden">{t.gameSortPopular}</span>
          <select value={sort} onChange={(event) => setSort(event.target.value)}>
            <option value="popular">{t.gameSortPopular}</option>
            <option value="new">{lang === 'ru' ? 'Сначала новые' : 'Саҥа бастакы'}</option>
          </select>
        </label>
      </div>
      {error && <p className="form-error" role="alert">{error}</p>}

      <section className="bonus-grid" aria-label={t.bonusShopTitle}>
        {offers.map(([id, title]) => (
          <article className="bonus-card" key={id}>
            <div className="bonus-media" aria-hidden="true" />
            <div className="bonus-card-content">
              <h3>{title}</h3>
              <p>{t.bonusDescription}</p>
              <strong className="bonus-price"><DiamondIcon /> 1 000 {t.bonusPrice}</strong>
              {codes[id] ? (
                <div className="bonus-code" role="status">
                  <span>{t.bonusReceived}</span>
                  <strong>{t.bonusCode}: {codes[id]}</strong>
                </div>
              ) : !ready ? (
                <button type="button" className="btn primary wide" disabled>{t.loading}</button>
              ) : user ? (
                <button
                  type="button"
                  className="btn primary wide"
                  disabled={Boolean(redeeming)}
                  onClick={() => redeem(id)}
                >
                  {redeeming === id ? t.loading : t.bonusGet}
                </button>
              ) : (
                <Link className="btn primary wide" to="/login?next=%2Fgames%2Fbonuses">{t.bonusGet}</Link>
              )}
            </div>
          </article>
        ))}
      </section>

      <section className="bonus-info" id="bonus-help">
        <span aria-hidden="true">?</span>
        <p>{t.bonusHelp}</p>
      </section>
    </div>
  );
}
