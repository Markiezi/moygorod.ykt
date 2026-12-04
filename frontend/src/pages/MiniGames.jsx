import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText } from '../api';
import { useAuth } from '../auth';
import { useLang } from '../lang';
import DiamondIcon from '../DiamondIcon';
import YakutiaMap from './YakutiaMap';

const SCENES = {
  pillars: { sky: '#cde4e8', land: '#b7c8ac', peak: '#7c887e' },
  city: { sky: '#d8e8ed', land: '#d7ceb9', peak: '#899ca4' },
  ice: { sky: '#d9ecf5', land: '#eaf5f6', peak: '#a8d0dd' },
  lake: { sky: '#cee3e5', land: '#9ab9a8', peak: '#667f78' },
  mountains: { sky: '#c8dce2', land: '#b8c2b5', peak: '#78898b' },
  river: { sky: '#d6e8ed', land: '#aabfa5', peak: '#879b91' },
};

function LocationScene({ scene, idPrefix = 'game', decorative = false }) {
  const colors = SCENES[scene] || SCENES.pillars;

  return (
    <svg
      className="game-scene"
      viewBox="0 0 800 340"
      role={decorative ? undefined : 'img'}
      aria-label={decorative ? undefined : 'Пейзаж Якутии'}
      aria-hidden={decorative || undefined}
    >
      <defs>
        <linearGradient id={`${idPrefix}-sky`} x2="0" y2="1">
          <stop stopColor={colors.sky} />
          <stop offset="1" stopColor="#f4f3e8" />
        </linearGradient>
        <linearGradient id={`${idPrefix}-river`} x2="0" y2="1">
          <stop stopColor="#b7d5d9" />
          <stop offset="1" stopColor="#7eafb7" />
        </linearGradient>
      </defs>
      <rect width="800" height="340" fill={`url(#${idPrefix}-sky)`} />
      <circle cx="650" cy="72" r="31" fill="#fff4c4" opacity=".8" />
      <path d="M0 224 104 126l72 70 111-113 119 141 104-102 136 111 92-85 62 70v122H0Z" fill={colors.peak} opacity=".68" />
      <path d="M0 245q100-32 195 5t192-2q105-36 209 7t204-2v87H0Z" fill={colors.land} />
      {scene === 'pillars' && (
        <g fill="#7b7569">
          <path d="m110 254 9-111 11-27 8 25 8 112Zm30 0 7-88 13-39 9 40 7 87Zm472 0 8-125 12-30 11 34 8 121Zm32 0 6-84 14-50 13 54 7 80Z" />
          <path d="M105 198h50M610 195h53" stroke="#cbc4b1" strokeWidth="5" opacity=".7" />
        </g>
      )}
      {scene === 'city' && (
        <g fill="#8298a1">
          <path d="M105 245v-70h62v70m18 0v-102h72v102m18 0v-66h59v66m277 0v-96h68v96m18 0v-72h53v72" />
          <path d="M216 143v-27l22-18 22 18v27Z" fill="#c47d56" />
        </g>
      )}
      {scene === 'ice' && <path d="M0 264q135-41 258-8t260-5q146-34 282 0v89H0Z" fill="#ecf7f5" />}
      {scene === 'lake' && <path d="M0 253q185-18 356 16t444-4v75H0Z" fill={`url(#${idPrefix}-river)`} />}
      {scene === 'mountains' && <path d="m245 214 85-97 65 80 63-110 112 131 85-81 100 104H0Z" fill="#889ba0" />}
      {scene === 'river' && <path d="M0 264q171-33 315 9t260-9q124-34 225 6v70H0Z" fill={`url(#${idPrefix}-river)`} />}
      <path d="M0 281q100-24 194 7t188-1q108-27 204 2t214-4" fill="none" stroke="#738e7a" strokeWidth="6" opacity=".5" />
      <g fill="#6c8273">
        <path d="m54 265 18-61 18 61Zm36 3 14-48 15 48Zm603 2 17-57 18 57Zm42-4 13-44 14 44Z" />
      </g>
    </svg>
  );
}

export default function MiniGames() {
  const { user, ready, updateDiamonds } = useAuth();
  const { lang, t } = useLang();
  const [round, setRound] = useState(null);
  const [guess, setGuess] = useState(null);
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [mapExpanded, setMapExpanded] = useState(false);
  const startedForUser = useRef(null);

  useEffect(() => {
    if (!mapExpanded) return undefined;
    const closeOnEscape = (event) => {
      if (event.key === 'Escape') setMapExpanded(false);
    };
    document.addEventListener('keydown', closeOnEscape);
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', closeOnEscape);
      document.body.style.overflow = '';
    };
  }, [mapExpanded]);

  async function startRound() {
    setLoading(true);
    setError('');
    setGuess(null);
    setResult(null);
    try {
      setRound(await api('/games/geoguessr/rounds', { method: 'POST' }));
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (ready && user && startedForUser.current !== user.email) {
      startedForUser.current = user.email;
      startRound();
    }
  }, [ready, user]);

  async function submitGuess() {
    if (!guess || !round) return;
    setLoading(true);
    setError('');
    try {
      const response = await api('/games/geoguessr/guess', {
        method: 'POST',
        body: { round_id: round.round_id, ...guess },
      });
      setResult(response);
      updateDiamonds(response.diamonds);
    } catch (requestError) {
      setError(errorText(requestError));
    } finally {
      setLoading(false);
    }
  }

  const title = lang === 'ru' ? 'ГеоГессер: Якутия' : 'ГеоГессер: Саха сирэ';
  const gameCards = t.gameCards;

  return (
    <div className="page-wrap frame mini-games">
      <p className="crumbs"><Link to="/">{t.home}</Link><span>›</span>{t.games}</p>
      <header className="page-head game-heading">
        <div>
          <span className="pill">{lang === 'ru' ? 'ИГРАЙ И ОТКРЫВАЙ ЯКУТИЮ' : 'САХА СИРИН ААР'}</span>
          <h1>{lang === 'ru' ? 'Мини-игры' : 'Кыра оонньуулар'}</h1>
          <p className="lede">{lang === 'ru' ? 'Исследуйте родной край и получайте алмазы за точные ответы.' : 'Төрөөбүт дойдугун билиҥ, алмаастар хомуй.'}</p>
        </div>
        {user && <div className="game-wallet"><DiamondIcon /><strong>{user.diamonds || 0}</strong><small>{t.diamonds}</small></div>}
      </header>

      <section className="game-catalog" aria-labelledby="game-catalog-title">
        <h2 id="game-catalog-title">{t.gameCatalogTitle}</h2>
        <div className="game-catalog-grid">
          {gameCards.map(([id, gameTitle, description, scene, available]) => (
            <article className={available ? 'game-tile available' : 'game-tile'} key={id}>
              <LocationScene scene={scene} idPrefix={`tile-${id}`} decorative />
              <div className="game-tile-content">
                <span className={available ? 'game-tile-status available' : 'game-tile-status'}>
                  {available ? t.gameAvailable : t.gameComingSoon}
                </span>
                <h3>{gameTitle}</h3>
                <p>{description}</p>
                {available ? (
                  <a className="text-link" href="#game-panel">{t.gamePlay}</a>
                ) : (
                  <span className="game-tile-soon">{t.gameComingSoon}</span>
                )}
              </div>
            </article>
          ))}
        </div>
      </section>

      <section className="game-card game-panel" id="game-panel" aria-labelledby="geoguessr-title">
        <div className="game-card-head">
          <div>
            <span className="game-kicker">{lang === 'ru' ? 'ГЕОГРАФИЯ • РЕСПУБЛИКА САХА' : 'САХА СИР • ГЕОГРАФИЯ'}</span>
            <h2 id="geoguessr-title">{title}</h2>
            <p>{lang === 'ru' ? 'Угадайте, где сделан этот снимок, и поставьте точку на карте.' : 'Хаартыска ханна оҥоһуллубутун таай, картаҕа бэлиэ туруор.'}</p>
          </div>
          <span className="game-reward"><DiamondIcon /> {lang === 'ru' ? 'до 10 алмазов за раунд' : '10 алмааска диэри'}</span>
        </div>

        {!ready ? (
          <p className="game-message">{t.loading}</p>
        ) : !user ? (
          <div className="game-login">
            <div className="game-login-icon"><DiamondIcon /></div>
            <h3>{lang === 'ru' ? 'Войдите, чтобы играть' : 'Оонньуурга киир'}</h3>
            <p>{lang === 'ru' ? 'Алмазы сохраняются в вашем аккаунте.' : 'Алмаастар аккаунккар хараҕар.'}</p>
            <Link to="/login?next=%2Fgames" className="btn primary">{t.login}</Link>
          </div>
        ) : (
          <>
            <div className="game-play">
              <div className="game-view">
                <LocationScene scene={round?.scene || 'pillars'} idPrefix="active-game" />
                <div className="scene-label">
                  <span>{lang === 'ru' ? 'ЯКУТИЯ' : 'САХА СИРЭ'}</span>
                  {round && <p>{round.clue[lang] || round.clue.ru}</p>}
                  {!round && <p>{loading ? t.loading : (lang === 'ru' ? 'Загрузка раунда…' : 'Оонньуу киллэрии…')}</p>}
                </div>
              </div>
              <aside className="game-map-panel">
                <div className="map-head">
                  <div><strong>{lang === 'ru' ? 'Где это?' : 'Ханна буоларый?'}</strong><span>{lang === 'ru' ? 'Нажмите на карту, чтобы поставить метку' : 'Картаҕа бэлиэ туруор'}</span></div>
                  <span className="north-mark">N ↑</span>
                </div>
                <YakutiaMap
                  key="inline-map"
                  guess={guess}
                  answer={result?.coordinates}
                  onGuess={setGuess}
                  lang={lang}
                  disabled={!round || Boolean(result) || loading}
                  onExpand={() => setMapExpanded(true)}
                />
                {error && <p className="form-error" role="alert">{error}</p>}
                {result ? (
                  <div className="game-result" role="status">
                    <div className="result-heading">
                      <div><span>{lang === 'ru' ? 'ЭТО БЫЛО' : 'БУОЛАРА'}</span><strong>{result.location[lang] || result.location.ru}</strong></div>
                      <b>+{result.diamonds_earned} <DiamondIcon /></b>
                    </div>
                    <div className="result-metrics">
                      <span>{lang === 'ru' ? 'Расстояние' : 'Кэтитэ'} <strong>{result.distance_meters < 1000 ? `${result.distance_meters} м` : `${(result.distance_meters / 1000).toFixed(1)} км`}</strong></span>
                      <span>{lang === 'ru' ? 'Очки' : 'Балы'} <strong>{result.score.toLocaleString(lang === 'ru' ? 'ru-RU' : 'ru-RU')}</strong></span>
                    </div>
                    <button className="btn primary wide" type="button" onClick={startRound} disabled={loading}>{lang === 'ru' ? 'Следующий раунд' : 'Атын оонньуу'}</button>
                  </div>
                ) : !round && error ? (
                  <button className="btn primary wide" type="button" onClick={startRound} disabled={loading}>
                    {lang === 'ru' ? 'Повторить загрузку' : 'Хатылаа киллэр'}
                  </button>
                ) : (
                  <button className="btn primary wide" type="button" onClick={submitGuess} disabled={!guess || !round || loading}>
                    {loading ? t.loading : (lang === 'ru' ? 'Проверить ответ' : 'Бэлиэтээ')}
                  </button>
                )}
              </aside>
            </div>
          </>
        )}
      </section>

      <div className="game-footnote">
        <DiamondIcon />
        <p>{lang === 'ru' ? 'Алмазы начисляются за раунд автоматически: чем ближе ваша отметка к месту, тем больше награда. Сейчас получить их можно только в ГеоГессере.' : 'Бэлиэ сөп түбэһэр буоллаҕына алмаас элбэх буолуо. Билигин ГеоГессер оонньуутунан эрэ алмаас хомуйуохха сөп.'}</p>
      </div>
      {mapExpanded && (
        <div className="map-modal-backdrop" role="presentation" onMouseDown={(event) => {
          if (event.target === event.currentTarget) setMapExpanded(false);
        }}>
          <section className="map-modal" role="dialog" aria-modal="true" aria-labelledby="full-map-title">
            <header className="map-modal-header">
              <div>
                <span>{lang === 'ru' ? 'ЯНДЕКС.КАРТЫ' : 'ЯНДЕКС КАРТАТА'}</span>
                <h2 id="full-map-title">{lang === 'ru' ? 'Карта Якутии' : 'Саха сирин картата'}</h2>
              </div>
              <button type="button" className="map-modal-close" onClick={() => setMapExpanded(false)} aria-label={lang === 'ru' ? 'Закрыть карту' : 'Картаны сап'}>×</button>
            </header>
            <YakutiaMap
              key="expanded-map"
              guess={guess}
              answer={result?.coordinates}
              onGuess={setGuess}
              lang={lang}
              disabled={!round || Boolean(result) || loading}
              expanded
            />
            <p className="map-modal-hint">{lang === 'ru' ? 'Введите название в строке поиска Яндекс.Карт или выберите точку на карте.' : 'Яндекс картатын көрдөөһүнүн киллэр эбэтэр картаҕа бэлиэни тал.'}</p>
          </section>
        </div>
      )}
    </div>
  );
}
