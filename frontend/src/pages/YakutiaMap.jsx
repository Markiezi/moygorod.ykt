import { useEffect, useRef, useState } from 'react';

const API_KEY = import.meta.env.VITE_YANDEX_MAPS_API_KEY?.trim() || '';
const REGION = { south: 55, north: 73, west: 105, east: 160 };
const YAKUTSK = [129.7042, 62.0278];
let yandexApiPromise;
let yandexUiPromise;

function loadYandexMaps() {
  if (window.ymaps3) return Promise.resolve(window.ymaps3.ready).then(() => window.ymaps3);
  if (!API_KEY) return Promise.reject(new Error('Добавьте ключ Яндекс.Карт в frontend/.env.local.'));

  if (!yandexApiPromise) {
    yandexApiPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      const params = new URLSearchParams({ apikey: API_KEY, lang: 'ru_RU' });
      script.src = `https://api-maps.yandex.ru/v3/?${params.toString()}`;
      script.async = true;
      script.dataset.yandexMaps = 'true';
      script.addEventListener('load', () => resolve(window.ymaps3), { once: true });
      script.addEventListener('error', () => {
        script.remove();
        reject(new Error('Не удалось загрузить Яндекс.Карты. Проверьте API-ключ и разрешённые домены.'));
      }, { once: true });
      document.head.appendChild(script);
    }).then((ymaps3) => {
      if (!ymaps3) throw new Error('Яндекс.Карты не инициализировались. Проверьте API-ключ.');
      return ymaps3.ready.then(() => ymaps3);
    }).catch((error) => {
      yandexApiPromise = null;
      throw error;
    });
  }

  return yandexApiPromise;
}

function loadYandexUi(ymaps3) {
  if (!yandexUiPromise) {
    ymaps3.import.registerCdn(
      'https://cdn.jsdelivr.net/npm/{package}',
      ['@yandex/ymaps3-default-ui-theme@0.0'],
    );
    yandexUiPromise = ymaps3.import('@yandex/ymaps3-default-ui-theme').catch((error) => {
      yandexUiPromise = null;
      throw error;
    });
  }
  return yandexUiPromise;
}

function isWithinYakutia([longitude, latitude]) {
  return longitude >= REGION.west
    && longitude <= REGION.east
    && latitude >= REGION.south
    && latitude <= REGION.north;
}

export default function YakutiaMap({ guess, answer, onGuess, lang, disabled, onExpand, expanded = false }) {
  const mapElement = useRef(null);
  const mapRef = useRef(null);
  const markersRef = useRef({ guess: null, answer: null });
  const markerClass = useRef(null);
  const latest = useRef({ onGuess, disabled, lang });
  const [mapError, setMapError] = useState('');
  const [mapReady, setMapReady] = useState(false);
  const [searchText, setSearchText] = useState('Республика Саха Якутия');
  const [searchQuery, setSearchQuery] = useState('Республика Саха Якутия');

  latest.current = { onGuess, disabled, lang };

  useEffect(() => {
    let active = true;
    setMapReady(false);
    setMapError('');

    async function initialize() {
      try {
        const ymaps3 = await loadYandexMaps();
        if (!active) return;

        const { YMap, YMapDefaultSchemeLayer, YMapDefaultFeaturesLayer, YMapControls, YMapListener } = ymaps3;
        const { YMapDefaultMarker, YMapSearchControl } = await loadYandexUi(ymaps3);
        if (!active) return;
        markerClass.current = YMapDefaultMarker;

        const map = new YMap(mapElement.current, {
          location: { center: [129.5, 64.5], zoom: expanded ? 3.5 : 3 },
        });
        map.addChild(new YMapDefaultSchemeLayer({}));
        map.addChild(new YMapDefaultFeaturesLayer({}));
        mapRef.current = map;

        function chooseCoordinates(coordinates, zoom = 12) {
          if (!Array.isArray(coordinates) || coordinates.length < 2) return;
          if (!isWithinYakutia(coordinates)) {
            setMapError(latest.current.lang === 'ru'
              ? 'Выберите точку в пределах Республики Саха (Якутия).'
              : 'Саха Өрөспүүбүлүкэтин сиринэн бэлиэни тал.');
            return;
          }

          setMapError('');
          map.update({ location: { center: coordinates, zoom, duration: 400 } });
          if (!latest.current.disabled) {
            latest.current.onGuess({ longitude: coordinates[0], latitude: coordinates[1] });
          }
        }

        const searchControl = new YMapSearchControl({
          searchResult(results) {
            const coordinates = results?.[0]?.geometry?.coordinates;
            if (coordinates) chooseCoordinates(coordinates);
          },
        });
        map.addChild(new YMapControls({ position: 'top left' }).addChild(searchControl));
        map.addChild(new YMapListener({
          layer: 'any',
          onClick(_object, event) {
            if (event?.coordinates) chooseCoordinates(event.coordinates, 5);
          },
        }));
        setMapReady(true);
      } catch (error) {
        if (active) setMapError(error.message || 'Не удалось открыть карту.');
      }
    }

    initialize();

    return () => {
      active = false;
      if (mapRef.current) mapRef.current.destroy();
      mapRef.current = null;
      markersRef.current = { guess: null, answer: null };
    };
  }, [expanded]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map || !mapReady) return;

    const YMapDefaultMarker = markerClass.current;
    if (!YMapDefaultMarker) return;

    for (const key of ['guess', 'answer']) {
      if (markersRef.current[key]) {
        map.removeChild(markersRef.current[key]);
        markersRef.current[key] = null;
      }
      const point = key === 'guess' && guess
        ? [guess.longitude, guess.latitude]
        : key === 'answer' && answer
          ? answer
          : null;
      if (!point) continue;

      const marker = new YMapDefaultMarker({
        coordinates: point,
        title: key === 'guess'
          ? (lang === 'ru' ? 'Ваша отметка' : 'Эн бэлиэҥ')
          : (lang === 'ru' ? 'Правильный ответ' : 'Сөптөөх хатыы'),
        color: key === 'guess' ? 'blue' : 'red',
        size: 'normal',
      });
      map.addChild(marker);
      markersRef.current[key] = marker;
    }
  }, [guess, answer, lang, mapReady]);

  const mapWidgetUrl = `https://yandex.com/map-widget/v1/?ll=${YAKUTSK[0]}%2C${YAKUTSK[1]}&z=4&mode=search&text=${encodeURIComponent(searchQuery)}`;
  const externalMapUrl = `https://yandex.com/maps/?ll=${YAKUTSK[0]}%2C${YAKUTSK[1]}&z=4&text=${encodeURIComponent(searchQuery)}`;

  return (
    <div className={`yakutia-map${expanded ? ' expanded' : ''}${!mapReady && mapError ? ' has-fallback' : ''}`}>
      <div className="yandex-map-canvas" ref={mapElement} aria-label={lang === 'ru' ? 'Интерактивная карта Якутии' : 'Саха сирин интэриэһинэй картата'} />
      {!mapReady && !mapError && (
        <div className="map-status" role="status">
          <strong>{lang === 'ru' ? 'Загружаем Яндекс.Карты…' : 'Яндекс картатын киллэрии…'}</strong>
        </div>
      )}
      {!mapReady && mapError && (
        <div className="map-fallback">
          <form
            className="map-search-fallback"
            onSubmit={(event) => {
              event.preventDefault();
              if (searchText.trim()) setSearchQuery(searchText.trim());
            }}
          >
            <label htmlFor={`yakutia-map-search-${expanded ? 'full' : 'inline'}`}>
              {lang === 'ru' ? 'Найти место на Яндекс.Картах' : 'Сирдэри Яндекс картатыгар бул'}
            </label>
            <div>
              <input
                id={`yakutia-map-search-${expanded ? 'full' : 'inline'}`}
                value={searchText}
                onChange={(event) => setSearchText(event.target.value)}
                placeholder={lang === 'ru' ? 'Например, Ленские столбы' : 'Өлүөнэ өтөхтөрө'}
              />
              <button type="submit">{lang === 'ru' ? 'Найти' : 'Бул'}</button>
            </div>
            <small>{lang === 'ru' ? `Для выбора игровой точки нужен активный API-ключ. ${mapError}` : `Оонньууга бэлиэни таларыгар API-код наада. ${mapError}`}</small>
          </form>
          <iframe
            key={searchQuery}
            title={lang === 'ru' ? 'Карта Якутии от Яндекс.Карт' : 'Саха сирин Яндекс картата'}
            src={mapWidgetUrl}
            allowFullScreen
            loading="lazy"
            referrerPolicy="strict-origin-when-cross-origin"
          />
          <a className="map-open-full" href={externalMapUrl} target="_blank" rel="noreferrer">
            {lang === 'ru' ? 'Открыть в Яндекс.Картах' : 'Яндекс картатыгар арый'}
          </a>
        </div>
      )}
      {mapError && mapReady && <p className="map-inline-error" role="status">{mapError}</p>}
      {onExpand && (
        <button
          className="map-expand"
          type="button"
          aria-label={lang === 'ru' ? 'Развернуть карту на весь экран' : 'Картаны толору экраҥҥа улаатыннар'}
          onClick={onExpand}
        >
          <svg viewBox="0 0 20 20" aria-hidden="true">
            <path d="M7 3H3v4m10-4h4v4M3 13v4h4m10-4v4h-4" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
          <span>{lang === 'ru' ? 'На весь экран' : 'Толору экран'}</span>
        </button>
      )}
    </div>
  );
}
