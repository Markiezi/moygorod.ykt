import { NavLink } from 'react-router-dom';
import { useAuth } from './auth';
import { useLang } from './lang';

const links = [
  ['/', 'home', true],
  ['/votes', 'votes', false],
  ['/propose', 'propose', false],
  ['/news', 'news', false],
  ['/volunteer', 'volunteer', false],
];

export default function Layout({ children }) {
  const { t, lang, setLang } = useLang();
  const { user, logout } = useAuth();

  return (
    <div className="page">
      <header className="site-header">
        <div className="frame">
          <div className="topline">
            <span>{t.tagline}</span>
            <span>moygorod.ykt.ru</span>
          </div>
          <div className="divider" />
          <div className="bar">
            <NavLink to="/" className="brand">
              <img src="/images/logo.png" alt="" width={42} height={42} />
              <span>
                <strong>{t.brand}</strong>
                <small>{t.brandSub}</small>
              </span>
            </NavLink>
            <nav>
              {links.map(([to, key, end]) => (
                <NavLink key={to} to={to} end={end} className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'}>
                  {t[key]}
                </NavLink>
              ))}
              <button type="button" className="lang-switch" onClick={() => setLang(lang === 'ru' ? 'sah' : 'ru')}>
                <span className={lang === 'ru' ? 'on' : ''}>RU</span>
                <span> / </span>
                <span className={lang === 'sah' ? 'on' : ''}>САХА</span>
              </button>
            </nav>
            {user ? (
              <button type="button" className="btn ghost login-btn" onClick={logout}>{t.logout}</button>
            ) : (
              <NavLink to="/login" className="btn ghost login-btn">{t.login}</NavLink>
            )}
          </div>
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
