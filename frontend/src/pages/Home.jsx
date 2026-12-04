import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, errorText, formatDate } from '../api';
import { Artwork } from '../art';
import { useLang } from '../lang';

export default function Home() {
  const { t, text } = useLang();
  const [featured, setFeatured] = useState(null);
  const [articles, setArticles] = useState([]);
  const [error, setError] = useState('');

  useEffect(() => {
    let alive = true;
    Promise.all([api('/initiatives'), api('/news')])
      .then(([votes, news]) => {
        if (!alive) return;
        const list = votes.data || [];
        setFeatured(list.find((item) => item.featured) || list[0] || null);
        const newsList = news.data || [];
        const featuredNews = newsList.find((item) => item.topic === 'people') || newsList[0];
        setArticles(featuredNews ? [featuredNews] : []);
      })
      .catch((err) => alive && setError(errorText(err) || t.loadError));
    return () => {
      alive = false;
    };
  }, [t.loadError]);

  return (
    <div className="frame home">
      <section className="hero">
        <div>
          <span className="pill">{t.platform}</span>
          <h1>{t.heroTitle1}<br />{t.heroTitle2}</h1>
          <p className="hero-copy">{t.heroText1}<br />{t.heroText2}</p>
          <div className="hero-actions">
            <Link className="btn primary" to="/propose">{t.proposeIdea}</Link>
            <Link className="btn ghost" to="/votes">{t.seeVotes}</Link>
          </div>
        </div>
        {featured && (
          <Link className="feature-card" to={`/votes/${featured.slug}`}>
            <Artwork name={featured.image} width={272} height={122} />
            <span className="badge success">{featured.status === 'closed' ? t.closedBadge : t.activeBadge}</span>
            <h2>{text(featured.title)}</h2>
            <p>{featured.status === 'closed' ? `${featured.support}% ${t.supported}` : text(featured.summary)}</p>
            <span className="text-link">{t.seeResults}</span>
          </Link>
        )}
      </section>

      <h2 className="participation-title">{t.participationTitle}</h2>
      <section className="action-grid">
        <article className="action-card">
          <span className="index">01</span>
          <h3>{t.step1Title}</h3>
          <p>{t.step1Text}</p>
          <Link to="/votes">{t.step1Link}</Link>
        </article>
        <article className="action-card">
          <span className="index">02</span>
          <h3>{t.step2Title}</h3>
          <p>{t.step2Text}</p>
          <Link to="/propose">{t.step2Link}</Link>
        </article>
        <article className="action-card">
          <span className="index">03</span>
          <h3>{t.step3Title}</h3>
          <p>{t.step3Text}</p>
          <Link to="/news">{t.step3Link}</Link>
        </article>
      </section>

      <section className="mobile-action-list" aria-label={t.participationTitle}>
        <article>
          <h3>{t.mobileVoteTitle}</h3>
          <p>{t.mobileVoteText}</p>
          <Link to="/votes">{t.mobileVoteLink}</Link>
        </article>
        <article>
          <h3>{t.mobileVolunteerTitle}</h3>
          <p>{t.mobileVolunteerText}</p>
          <Link to="/volunteer">{t.mobileVolunteerLink}</Link>
        </article>
        <article>
          <h3>{t.mobileSupportTitle}</h3>
          <p>{t.mobileSupportText}</p>
          <Link to="/votes">{t.mobileSupportLink}</Link>
        </article>
      </section>

      <div className="section-head">
        <h2>{t.cityDetails}</h2>
        <Link to="/news">{t.allNews}</Link>
      </div>
      {error && <p className="form-error">{t.loadError}</p>}
      <section className="news-grid">
        {articles.map((article) => (
          <article className="news-card" key={article.slug}>
            <Artwork name={article.image} width={90} height={116} />
            <div>
              <span className="topic">{t.topics[article.topic]}</span>
              <h3>{text(article.title)}</h3>
              <time>{formatDate(article.published_on)}</time>
            </div>
            <Link to={`/news/${article.slug}`}>{t.readMore}</Link>
          </article>
        ))}
      </section>
    </div>
  );
}
