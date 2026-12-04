import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, formatDate } from '../api';
import { Artwork } from '../art';
import { useLang } from '../lang';

export default function NewsPage() {
  const { t, text } = useLang();
  const [query, setQuery] = useState('');
  const [topic, setTopic] = useState('');
  const [sort, setSort] = useState('newest');
  const [articles, setArticles] = useState([]);
  const [state, setState] = useState('loading');

  useEffect(() => {
    const params = new URLSearchParams();
    if (query.trim()) params.set('q', query.trim());
    if (topic) params.set('topic', topic);
    if (sort) params.set('sort', sort);
    api(`/news?${params.toString()}`)
      .then((data) => {
        setArticles(data.data || []);
        setState('ready');
      })
      .catch(() => setState('error'));
  }, [query, topic, sort]);

  const topics = [
    ['', t.allNewsTopic],
    ['improvement', t.topics.improvement],
    ['voting', t.topicVotes],
    ['people', t.topics.people],
  ];

  return (
    <div className="frame page-wrap news-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.newsCrumb}</p>
        <h1>{t.newsTitle}</h1>
        <p className="lede">{t.newsLead}</p>
      </header>
      <form className="filters" onSubmit={(event) => event.preventDefault()}>
        <input value={query} onChange={(event) => setQuery(event.target.value)} placeholder={t.searchPlaceholder} />
        <select value={topic} onChange={(event) => setTopic(event.target.value)} aria-label={t.allTopics}>
          <option value="">{t.allTopics}</option>
          <option value="improvement">{t.topics.improvement}</option>
          <option value="voting">{t.topicVotes}</option>
          <option value="people">{t.topics.people}</option>
        </select>
        <select value={sort} onChange={(event) => setSort(event.target.value)} aria-label={t.dateLabel}>
          <option value="newest">{t.dateLabel}</option>
          <option value="oldest">{t.oldest}</option>
        </select>
        <button className="btn primary" type="submit">{t.find}</button>
      </form>
      <div className="news-layout">
        <div className="stack">
          {state === 'loading' && <p className="lede">{t.loading}</p>}
          {state === 'error' && <p className="form-error">{t.loadError}</p>}
          {state === 'ready' && articles.length === 0 && <p className="lede">{t.emptyNews}</p>}
          {articles.map((article) => (
            <article className="list-card" key={article.slug}>
              <Artwork name={article.image} width={142} height={132} />
              <div>
                <p className="meta">{t.topics[article.topic]}   ·   {formatDate(article.published_on)}</p>
                <h2>{text(article.title)}</h2>
                <p>{text(article.excerpt)}</p>
                <Link to={`/news/${article.slug}`}>{t.readMore}</Link>
              </div>
            </article>
          ))}
          <p className="latest">{t.latest}</p>
        </div>
        <aside className="side-stack">
          <section className="panel topics">
            <h2>{t.topicTitle}</h2>
            {topics.map(([key, label]) => (
              <button key={label} type="button" className={topic === key ? 'topic-btn active' : 'topic-btn'} onClick={() => setTopic(key)}>
                {label}
              </button>
            ))}
          </section>
          <section className="guide compact">
            <h2>{t.sideTitle1}<br />{t.sideTitle2}</h2>
            <p>{t.sideText1}<br />{t.sideText2}</p>
            <Link className="btn primary wide" to="/propose">{t.proposeIdea}</Link>
          </section>
        </aside>
      </div>
    </div>
  );
}
