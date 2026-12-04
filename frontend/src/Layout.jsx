import { NavLink } from 'react-router-dom';
import { useEffect, useState } from 'react';
import { useAuth } from './auth';
import { useDistricts } from './districts';
import { useLang } from './lang';
import BrandLogo from './BrandLogo';

const links = [
  ['/', 'home', true],
  ['/votes', 'votes', false],
  ['/propose', 'propose', false],
  ['/news', 'news', false],
  ['/fundraising', 'fundraising', false],
  ['/volunteer', 'volunteer', false],
  ['/games', 'games', false],
];

export default function Layout({ children }) {
  const { t, lang, setLang } = useLang();
  const { user, updateDistrict } = useAuth();
  const { districts, districtsError } = useDistricts();
  const [districtError, setDistrictError] = useState('');
  const [navigationOpen, setNavigationOpen] = useState(false);
  const [largeText, setLargeText] = useState(() => localStorage.getItem('moygorod_large_text') === 'true');
  const [highContrast, setHighContrast] = useState(() => localStorage.getItem('moygorod_high_contrast') === 'true');

  useEffect(() => {
    document.documentElement.dataset.textSize = largeText ? 'large' : 'normal';
    localStorage.setItem('moygorod_large_text', String(largeText));
  }, [largeText]);

  useEffect(() => {
    document.documentElement.dataset.contrast = highContrast ? 'high' : 'normal';
    localStorage.setItem('moygorod_high_contrast', String(highContrast));
  }, [highContrast]);

  async function changeDistrict(event) {
    setDistrictError('');
    try {
      await updateDistrict(event.target.value ? Number(event.target.value) : null);
    } catch {
      setDistrictError(t.districtSaveError);
    }
  }

  return (
    <div className="page">
      <header className="site-header">
        <div className="frame">
          <div className="bar">
            <NavLink to="/" className="brand">
              <BrandLogo />
              <span>
                <strong>{t.brand}</strong>
                <small>{t.brandSub}</small>
              </span>
            </NavLink>
            <button
              type="button"
              className="menu-toggle"
              aria-expanded={navigationOpen}
              aria-controls="main-navigation"
              aria-label={t.mainNavigation}
              onClick={() => setNavigationOpen((value) => !value)}
            >
              <span aria-hidden="true">☰</span>
            </button>
            <nav id="main-navigation" className={navigationOpen ? 'main-navigation open' : 'main-navigation'} aria-label={t.mainNavigation}>
              {links.map(([to, key, end]) => (
                <NavLink
                  key={to}
                  to={to}
                  end={end}
                  onClick={() => setNavigationOpen(false)}
                  className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'}
                >
                  {t[key]}
                </NavLink>
              ))}
              {['moderator', 'admin'].includes(user?.role) && (
                <NavLink to="/moderation" className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'}>
                  {t.moderation}
                </NavLink>
              )}
              <button
                type="button"
                className="lang-switch"
                aria-label={t.changeLanguage}
                onClick={() => setLang(lang === 'ru' ? 'sah' : 'ru')}
              >
                <span className={lang === 'ru' ? 'on' : ''}>RU</span>
                <span> / </span>
                <span className={lang === 'sah' ? 'on' : ''}>САХА</span>
              </button>
              <div className="accessibility-tools">
                <button
                  type="button"
                  className="accessibility-toggle"
                  aria-pressed={largeText}
                  aria-label={t.largeText}
                  onClick={() => setLargeText((value) => !value)}
                >
                  A+
                </button>
                <button
                  type="button"
                  className="accessibility-toggle"
                  aria-pressed={highContrast}
                  aria-label={t.highContrast}
                  onClick={() => setHighContrast((value) => !value)}
                >
                  {t.contrast}
                </button>
              </div>
            </nav>
            <div className="header-actions">
              {user ? (
                <NavLink to="/profile" className="btn ghost login-btn">{t.profile}</NavLink>
              ) : (
                <NavLink to="/login" className="btn ghost login-btn">{t.login}</NavLink>
              )}
            </div>
          </div>
          <div className={navigationOpen ? 'mobile-shortcuts nav-open' : 'mobile-shortcuts'}>
            <NavLink className="mobile-shortcut" to="/" end onClick={() => setNavigationOpen(false)}>{t.home}</NavLink>
            {user ? (
              <NavLink className="mobile-shortcut" to="/profile" onClick={() => setNavigationOpen(false)}>{t.profile}</NavLink>
            ) : (
              <NavLink className="mobile-shortcut" to="/login" onClick={() => setNavigationOpen(false)}>{t.login}</NavLink>
            )}
          </div>
          <button
            type="button"
            className="mobile-accessibility"
            aria-pressed={largeText}
            onClick={() => setLargeText((value) => !value)}
          >
            {t.accessibilityVersion}
          </button>
          {user && (
            <div className="profile-district">
              <label>
                {t.profileDistrict}
                <select value={user.district?.id || ''} onChange={changeDistrict}>
                  <option value="">{t.chooseDistrict}</option>
                  {districts.map((district) => (
                    <option key={district.id} value={district.id}>{district.name[lang]}</option>
                  ))}
                </select>
              </label>
              {districtError && <p className="form-error" role="alert">{districtError}</p>}
              {districtsError && <p className="form-error" role="alert">{t.loadError}</p>}
              {user.district && !user.residency_verified && <span className="hint">{t.residencyVerificationNotice}</span>}
            </div>
          )}
        </div>
      </header>
      <main>{children}</main>
      <footer className="site-footer">
        <div className="frame">
          <div className="divider" />
          <div className="footer-row">
            <strong>{t.brand}</strong>
            <span>{t.footerLine}</span>
            <span className="footer-meta">moygorod.ykt.ru   ·   RU / САХА</span>
          </div>
        </div>
      </footer>
    </div>
  );
}
