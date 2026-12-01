# Архитектура платформы

## Схема базы данных

```mermaid
erDiagram
    districts ||--o{ users : "profile district"
    districts ||--o{ initiatives : "initiative scope"
    districts ||--o{ ballots : "district at vote time"
    districts ||--o{ proposals : "submission district"
    districts ||--o{ volunteer_signups : "signup district"
    users ||--o{ ballots : casts
    initiatives ||--o{ ballots : receives
    users ||--o{ proposals : submits
    users ||--o{ proposals : reviews
    users ||--o{ volunteer_signups : reviews
    proposals ||--o{ proposal_photos : contains

    districts {
        bigint id PK
        string slug UK
        string name_ru
        string name_sah
        boolean is_active
    }
    users {
        bigint id PK
        string email UK
        timestamp email_verified_at
        bigint district_id FK
        timestamp residency_verified_at
        string role
    }
    initiatives {
        bigint id PK
        string slug UK
        bigint district_id FK "nullable means city-wide"
        string status
        unsigned_integer support_count
        unsigned_integer against_count
        unsigned_integer abstain_count
        date closed_on
    }
    ballots {
        bigint id PK
        bigint user_id FK
        bigint initiative_id FK
        bigint district_id FK "snapshot"
        string choice
    }
    proposals {
        bigint id PK
        bigint user_id FK
        bigint district_id FK
        string status
        bigint reviewer_id FK
        timestamp reviewed_at
        string ai_suggested_category
    }
    proposal_photos {
        bigint id PK
        bigint proposal_id FK
        string path
    }
    volunteer_signups {
        bigint id PK
        bigint district_id FK
        string status
        bigint reviewer_id FK
        timestamp reviewed_at
    }
    news_articles {
        bigint id PK
        string slug UK
        string topic
        date published_on
    }
```

Districts are maintained by moderators and disabled instead of deleted, preserving historical ballot attribution. A resident may change their profile district, but doing so clears `residency_verified_at`. Each ballot stores the district used at cast time. The unique database constraint on `(user_id, initiative_id)` enforces one ballot per account and initiative.

## Голос: от кнопки до результата

1. `frontend/src/pages/VotePage.jsx`, функция `vote`, отправляет `POST /api/initiatives/{slug}/ballots`.
2. `backend/routes/api.php` применяет `auth:sanctum`, подтверждение email и `throttle:vote`.
3. `VoteInitiativeRequest` проверяет допустимый вариант; `VoteInitiativeDto::fromRequest()` передаёт типизированные данные в сервис.
4. `InitiativeService::vote()` перечитывает пользователя, требует подтверждённое проживание в активном округе, блокирует строку инициативы транзакцией, проверяет статус/срок и блокирует существующий ballot.
5. Создание/изменение ballot защищено уникальным индексом `(user_id, initiative_id)`. В той же транзакции обновляются счётчики инициативы; district-specific результаты агрегируются по ballot snapshot.
6. Сервис возвращает представление инициативы с процентами и `my_choice`; React помещает его в состояние страницы и отображает результат.

Тест `VotingSecurityTest::test_email_verification_is_required_and_a_resident_can_update_their_single_ballot` проходит этот путь через HTTP и проверяет запись в таблице `ballots`, запрет повторного увеличения счётчика и смену варианта. `test_results_can_be_filtered_by_the_district_recorded_with_each_ballot` проверяет раздельные результаты округов.

### Проверка проживания

Проверка email работает через подписанную ссылку. Для права голоса дополнительно требуется проверка проживания. `ResidentIdentityProvider` сейчас привязан к `UnavailableResidentIdentityProvider`: endpoint возвращает `503`, не принимает самоотчёт за подтверждение и не создаёт фиктивную верификацию. Для запуска голосований нужно подключить утверждённого поставщика/протокол проверки и заменить binding в `AppServiceProvider`; до этого голосование намеренно закрыто.

## Модерация и ИИ

- Предложения и заявки волонтёров сохраняются со статусом `pending`; публичный поиск предложений показывает только `approved`.
- Доступ к очереди, решениям и каталогу округов контролируется backend Gate `moderate` для ролей `moderator`/`admin`. Назначайте роль только доверенному оператору через административный процесс.
- Первый доверенный оператор создаётся отдельно после регистрации: `php artisan tinker --execute="App\\Models\\User::where('email', 'operator@example.test')->update(['role' => 'admin']);"`. Не выдавайте роль через публичный API.
- Модель классификации является подсказкой модератору и не принимает решение о публикации.
- Вызов модели выключен по умолчанию (`LOCAL_AI_MODEL` не задан). При настройке `LOCAL_AI_URL` приложение разрешает только `http://localhost`, `127.0.0.1` или `::1`; пользовательские тексты не отправляются во внешние API. По умолчанию Ollama-совместимый endpoint — `http://127.0.0.1:11434`.

## Ограничения запросов и DDoS

Приложение применяет лимиты на уровне Laravel: общий API — 60 запросов/минуту на IP или пользователя; вход — 5/минуту на IP и email; регистрация — 3/минуту и 5/час на IP; голос — 10/минуту на пользователя и 30/минуту на IP. Это уменьшает application-level abuse, но не останавливает объёмную сетевую DDoS-атаку. Для production нужны CDN/WAF/провайдер защиты от DDoS, лимиты тела запроса и соединений на reverse proxy, мониторинг и общий Redis cache для синхронизации лимитов между экземплярами. Не считать локальный `array` cache production-хранилищем лимитов.

Токены Sanctum имеют срок действия 60 минут по умолчанию (`SANCTUM_EXPIRATION`).

## Матрица тестирования

Команда: `cd backend; php artisan test`.

| Область | Проверка | Ожидаемый результат | Автотест |
|---|---|---|---|
| Регистрация | Успешная регистрация | Создан пользователь без подтверждённой почты, отправлено письмо | `VotingSecurityTest` |
| Голос | Email не подтверждён | Ответ 403, ballot не создаётся | `VotingSecurityTest` |
| Голос | Один пользователь повторяет тот же голос | В БД остаётся одна запись, счётчик не дублируется | `VotingSecurityTest` |
| Голос | Пользователь меняет вариант | Та же запись обновлена, счётчики пересчитаны | `VotingSecurityTest` |
| Голосование | Истёк `closed_on`, статус всё ещё active | Ответ 422, голос не записан | `VotingSecurityTest` |
| Округа | Фильтр результатов по district snapshot | В каждом округе показан свой результат | `VotingSecurityTest` |
| Модерация | Резидент открывает очередь | Ответ 403 | `ModerationDistrictTest` |
| Модерация | Модератор одобряет pending proposal | Статус approved и предложение появляется публично | `ModerationDistrictTest` |
| Округ | Житель меняет округ профиля | Сброшен статус подтверждения проживания | `ModerationDistrictTest` |
| Идентификация | Провайдер не настроен | Ответ 503, отметка резидентства не ставится | `IdentityAndRateLimitTest` |
| Защита от перебора | Шестой запрос входа за минуту | Ответ 429 | `IdentityAndRateLimitTest` |
| ИИ | Заглушка без модели | Не выполняется HTTP-запрос | `LocalProposalClassifierTest` |
| ИИ | Настроен не-loopback URL | Исключение конфигурации, внешний запрос не выполняется | `LocalProposalClassifierTest` |
| Интерфейс | Мобильная ширина и доступность | Проверить ручным просмотром при 320/375/768 px, клавиатурой и увеличенным текстом | В процессе |

## Ручная проверка доступности

Перед выпуском пройти основные сценарии только клавиатурой, проверить видимый focus, подписи у форм и округов, объявления статуса голосования, высокий контраст, увеличение текста, reflow без горизонтальной прокрутки на 320 px и работу при 200% zoom. Это не заменяет тестирование со скринридером и участниками старшего поколения.
