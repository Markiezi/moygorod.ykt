import { useAuth } from './auth';
import { useLang } from './lang';
import DiamondIcon from './DiamondIcon';

export default function DiamondBalance() {
  const { user } = useAuth();
  const { t } = useLang();

  if (!user) return null;

  const balance = Number(user.diamonds || 0);

  return (
    <div className="diamond-balance" role="group" aria-label={`${t.diamonds}: ${balance.toLocaleString('ru-RU')}`}>
      <strong>{balance.toLocaleString('ru-RU')}</strong>
      <DiamondIcon decorative />
    </div>
  );
}
