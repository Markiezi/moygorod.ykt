import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { api, formatDate } from '../api';
import { Artwork } from '../art';
import { useLang } from '../lang';

export default function ArticlePage() {
  const { slug } = useParams();
  const { t, text } = useLang();
  const [article, setArticle] = useState(null);
  const [error, setError] = useState(false);

  useEffect(() => {
    setArticle(null);
    api(`/news/${slug}`).then(setArticle).catch(() => setError(true));
  }, [slug]);

  if (!article && !error) return <div className="frame page-wrap"><p className="lede">{t.loading}</p></div>;
  if (!article) return <div className="frame page-wrap"><p className="form-error">{t.loadError}</p></div>;

  return (
    <div className="frame page-wrap article-page">
      <header className="page-head">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> <Link to="/news">{t.news}</Link></p>
        <p className="meta">{t.topics[article.topic]}   ·   {formatDate(article.published_on)}</p>
        <h1>{text(article.title)}</h1>
        <p className="lede">{text(article.excerpt)}</p>
      </header>
      <article className="article">
        <Artwork name={article.image} width={294} height={176} />
        {text(article.body).split('\n\n').map((paragraph) => <p key={paragraph}>{paragraph}</p>)}
      </article>
      <Link className="back-link" to="/news">{t.allNews}</Link>
    </div>
  );
}
