import { createContext, useContext, useMemo, useState } from 'react';
import { copy } from './copy';

const LangContext = createContext(null);

export function LangProvider({ children }) {
  const [lang, setLang] = useState(() => localStorage.getItem('moygorod_lang') === 'sah' ? 'sah' : 'ru');

  const value = useMemo(() => ({
    lang,
    t: copy[lang],
    setLang(next) {
      localStorage.setItem('moygorod_lang', next);
      setLang(next);
    },
    text(field) {
      if (!field) return '';
      return field[lang] || field.ru || '';
    },
  }), [lang]);

  return <LangContext.Provider value={value}>{children}</LangContext.Provider>;
}

export function useLang() {
  return useContext(LangContext);
}
