import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api, formatDate } from '../api';
import { Artwork } from '../art';
import DiamondBalance from '../DiamondBalance';
import DistrictFilter from '../DistrictFilter';
import { useDistricts } from '../districts';
import { useLang } from '../lang';

export default function Votes() {
  const { t, text } = useLang();
  const { selectedDistrictId } = useDistricts();
  const [items, setItems] = useState([]);
  const [error, setError] = useState(false);

  useEffect(() => {
    const query = selectedDistrictId ? `?district_id=${encodeURIComponent(selectedDistrictId)}` : '';
    api(`/initiatives${query}`)
      .then((data) => setItems(data.data || []))
      .catch(() => setError(true));
  }, [selectedDistrictId]);

  return (
    <div className="frame page-wrap votes-page">
      <header className="page-head with-diamond-balance">
        <p className="crumbs"><Link to="/">{t.home}</Link> <span>/</span> {t.votes}</p>
        <DiamondBalance />
        <h1>{t.votesTitle}</h1>
        <p className="lede">{t.votesLead}</p>
      </header>
      {error && <p className="form-error">{t.loadError}</p>}
      <DistrictFilter />
      <div className="stack">
        {items.map((item) => (
          <Link className="list-card" key={item.slug} to={`/votes/${item.slug}`}>
            <Artwork name={item.image} width={142} height={132} />
            <div>
              <p className="meta">{item.status === 'closed' ? t.closedBadge : t.activeBadge}{item.closed_on ? `   ·   ${formatDate(item.closed_on)}` : ''}</p>
              <h2>{text(item.title)}</h2>
              <p>{text(item.summary)}</p>
              <span className="text-link">{t.seeResults}</span>
            </div>
          </Link>
        ))}
      </div>
    </div>
  );
}
