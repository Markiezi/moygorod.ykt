# Мой Якутск

Платформа городских инициатив: жители предлагают идеи, голосуют за проекты и читают новости города. Интерфейс собран по макету «Мой Якутск» и работает на русском и саха.

## Стек

- **frontend** — React и Vite
- **backend** — Laravel, API с авторизацией через Sanctum
- **база** — PostgreSQL

## Страницы

| Адрес | Что на экране |
| --- | --- |
| `/` | Главная |
| `/votes` | Список голосований |
| `/votes/osveshchenie-ulicy` | Результаты голосования |
| `/propose` | Новая инициатива |
| `/news` | Новости |
| `/volunteer` | Запись волонтёров |
| `/login` | Вход и регистрация |

Голосовать и отправлять инициативу можно только после входа. Переключатель **RU / САХА** меняет язык интерфейса.

## Что нужно заранее

- PHP 8.2 и Composer
- Node.js 20 или новее
- PostgreSQL 16

## Запуск

### 1. База

Создайте базу `moygorod`:

```powershell
& "C:\Program Files\PostgreSQL\16\bin\psql.exe" -U postgres -c "CREATE DATABASE moygorod;"
```

### 2. API

```powershell
cd backend
copy .env.example .env
php artisan key:generate
```

В `backend/.env` укажите пароль PostgreSQL:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=moygorod
DB_USERNAME=postgres
DB_PASSWORD=ваш_пароль
```

Для локальной проверки аккаунта оставьте `APP_ENV=local`, задайте `APP_URL=http://127.0.0.1:8000` и `RESIDENCY_VERIFICATION_CODE=local-demo-code`. Письма в локальном режиме записываются в `backend/storage/logs/laravel.log`: откройте ссылку подтверждения из последнего письма. После подтверждения почты введите `local-demo-code` на странице голосования, выбрав округ профиля. Код действует только при `APP_ENV=local` и `APP_DEBUG=true`.

Сидер добавляет демонстрационный Центральный округ для профиля. Если база уже создана, выполните `php artisan db:seed`, чтобы добавить его.

Дальше миграции, тестовые данные и ссылка на загруженные фото:

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API будет на http://127.0.0.1:8000.

### 3. Сайт

В другом окне терминала:

```powershell
cd frontend
npm install
npm run dev
```

Vite выведет адрес сайта в терминал (обычно http://localhost:5173). Если этот порт занят, Vite выберет следующий свободный порт — откройте адрес, указанный после `Local`. Запросы к `/api` Vite пересылает на Laravel.

В базе уже есть голосование «Освещение улицы», открытое голосование «Двор у школы» и три новости. Тестовые аккаунты создавайте локально через фабрики или регистрацию; сидер не задаёт общий пароль.

## Сборка фронтенда

```powershell
cd frontend
npm run build
```

Готовые файлы появятся в `frontend/dist`.
