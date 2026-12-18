# Changelog

Все заметные изменения в этом проекте документируются в этом файле.

Формат основан на [Keep a Changelog](https://keepachangelog.com/ru/1.0.0/),
проект придерживается [семантического версионирования](https://semver.org/lang/ru/).

Версия SDK равна версии публичного API. Здесь описаны изменения SDK; изменения самого API —
в [официальном changelog API Авито Рекламы](https://www.avito.ru/developers/api-catalog/ads/changelog), ссылки на его записи
есть в каждом релизе начиная с 1.4.0.

## [1.8.0] — 2026-12-18

Синхронизация с публичным swagger 1.8.0. Существующие методы и модели API не менялись.

Изменения API:

- [2026-12-14](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-12-14) — swagger 1.8.0, шесть методов для счётчиков и их целей.

### Added
- Ресурс `$client->counters()` (`CounterResource`) — счётчики сайтов и цели счётчиков:
  - `list(int $limit = 100, int $page = 1, bool $withFavicon = false)` и `iterate(int $limit = 200,
    bool $withFavicon = false)` — счётчики аккаунта; `withFavicon` передаётся, только если `true`;
  - `create(string $mainDomain, ?string $name = null): int` — ID созданного счётчика (не заданное имя
    не передаётся; вместе со счётчиком API создаёт цель «Визит»);
  - `update(int $counterId, ?string $name = null, ?bool $ecomEnabled = null, ?string $dataLayerName = null)`;
  - `listGoals(int $counterId, int $limit = 100, int $page = 1)`, `iterateGoals(int $counterId, int $limit = 200)`;
  - `createGoal(int $counterId, string $name, string $targetType, $condition): int` — условие
    `CounterGoalCondition` или массив (уходит как есть);
  - `updateGoal(int $counterId, int $goalId, ?string $name = null, ?string $targetType = null)`.
- Права ключа: `counter.read` — списки, `counter.write` — создание и изменение (таблица «Права ключа»
  в README и описание каждого метода). Лимит каждого метода — 10 запросов в минуту: при `429`
  транспорт ждёт и повторяет запрос, поэтому `iterate()` и `iterateGoals()` по умолчанию запрашивают
  страницы по 200 записей.
- Проверки до запроса (`ValidationException`): `limit` — 1–200, `page` — от 1; `update()` и
  `updateGoal()` без единого заданного поля (в тело уходят только поля не `null`). Общие
  `ListRequest::MAX_LIMIT = 100` и `DEFAULT_LIMIT = 20` остальных списков не менялись.
- Модели `Counter` (`getId()`, `getAccountId()`, `getName()`, `getMainDomain()`, `getDomains()`,
  `getStatus()`, `getCreatedAt()`, `getLastEventAt()`, `getFavicon()`, `isEcomEnabled()`,
  `getDataLayerName()`), `CounterGoal` (`getId()`, `getCounterId()`, `getName()`, `getTargetType()`,
  `getStatus()`, `getLastEventAt()`, `getOccurrenceCondition()`) и `CounterGoalCondition`
  (`getOccurrenceType()`, `getWatchPageUrl()`, `getGoalName()`, `getEcomEventName()`). `null` —
  «значения нет», не `false` и не пустая строка; даты — строками, как в остальных моделях.
- Конструкторы условия цели: `CounterGoalCondition::pageView($watchPageUrl)`, `jsEvent($goalName)`,
  `visit()` — SDK отправляет канонические `pageView`, `jsGoal`, `visit`.
- Enum `CounterStatus` (`unknown`, `active`, `no_data`) и `CounterGoalTargetType` (`purchase`,
  `subscription`, `application_filling_out`, `contact`, `registration`, `visit`, `ecom`); константы
  известных значений `CounterGoalStatus` (`active`, `no_data`, `unknown`) и `CounterGoalOccurrenceType`
  (`pageView`, `jsGoal`, `visit`, `ecom`). Неизвестные значения в ответах возвращаются строкой как есть.
- Списки без общего числа записей: `PaginatedResult::withoutTotal()` и `hasTotal()`. У списков
  счётчиков и целей API `total` не возвращает: `getTotal()` — 0, `hasNextPage()` — `true`, если
  страница заполнена полностью. `ResultIterator::iteratePages()` — обход по номеру страницы.

### Fixed
- `ContractBuilder`: правила по типу договора приведены к таблице документации API «Что обязательно
  по типу». `number` больше не обязателен для `service` и `intermediary` (API не требует его с swagger
  1.6.1); для `external` теперь нельзя передавать `number`, `subject` и `object` (как и раньше —
  `parentId`). Тексты ошибок и описания методов билдера — по той же таблице.
- Ошибки API простым текстом (не JSON): текст ответа (без пробелов по краям, до 1000 символов) теперь
  попадает в сообщение исключения — например, `counter with this domain already exists for this account`
  на 400. Раньше вместо него было общее «Запрос … завершился с HTTP N». JSON-ошибки и пустое тело — как раньше.

## [1.7.1] — 2026-12-09

Синхронизация с публичным swagger 1.7.1 (включает изменения 1.6.0, 1.6.1 и 1.7.0).

Изменения API:

- [2026-12-08](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-12-08) — swagger 1.7.1, `campaignIDs` в дереве кампаний необязателен;
- [2026-11-26](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-11-26) — swagger 1.6.1, уточнения баланса, пагинации, создания аккаунта, рекламодателя и договора;
- [2026-11-25](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-11-25) — swagger 1.6.0 и 1.7.0: стратегия, цели и посадочная в кампаниях, ставка в группах, посадочная и значения ККТУ в креативах; дерево кампаний; права ключа.

### Added
- `AccountResource::getEntityTree(array $campaignIds = [])` — дерево кампаний, групп и креативов
  (`GET …/entity-tree`), только ID и названия: `EntityTree::getCampaigns()` → `CampaignTreeNode`
  (`getGroups()`) → `GroupTreeNode` (`getCreatives()`) → `CreativeTreeNode`. Без ID — все кампании
  аккаунта (параметр не передаётся), с ID — только перечисленные (параметр повторяется). Нецелый ID —
  `ValidationException` до запроса. Право `public`.
- Кампания: `Campaign::getCampaignStrategy()` (enum `CampaignStrategy`: `maxClicks`, `maxConversion`,
  `maxImpressions`, `maxReach`), `getGoals()` (`?CampaignGoals`: `getClickIn()` — типы действий
  на Авито, `getClickOut()` — ID целей счётчика), `getLanding()` (`?Landing`).
- Группа: `Group::getBidding()` (`?GroupBidding`: `getMode()` — enum `GroupBiddingMode` `manual`/`autoBid`,
  `getAutoBidMode()` — enum `GroupAutoBidMode` `minBid`/`maxBid`, `getPrice()` — `?float`, рубли
  с НДС с копейками, для `minBid` — null). Формат группы `GroupFormat::MEDIA_NATIVE` (`mediaNative`).
- Креатив: `Creative::getLanding()` (`?Landing`), `getKktuFieldValues()` — значения полей ККТУ
  `['ID поля' => 'строка']` (`getKktuFields()` остаётся).
- Модель `Landing`: `getId()`, `getAccountId()`, `getLink()` (готовая ссылка), `getStatus()`,
  `getTargetType()` (константы известных значений — `LandingTargetType`: `external`, `item`,
  `user_profile`, `brands_profile`, `brandspace`), `getCounterId()`, `getResolvedUrl()`,
  `getInheritsParentLanding()`.
- Права ключа: раздел «Права ключа» в README (метод SDK → право), право — в описании каждого метода;
  ответ 403 (`AccessDeniedException`) — в том числе нехватка права у ключа.
- Новые enum значения в ответах API не проверяют: неизвестное значение возвращается строкой как есть.

### Changed
- `ContractBuilder` больше не требует `isReportingRequired` (договоры service и intermediary) и
  `isFundsAllocationToPrincipal` (intermediary): с swagger 1.6.1 API подставляет `false`, если поля нет.
  Не заданный флаг в тело запроса не попадает, заданный явно — уходит как есть.
- `ChildAccountResource::createNonpayerChild()`: `$isSelfAdvertisingEnabled` необязателен, по
  умолчанию `true` (как в API). Вызовы с двумя аргументами работают как раньше. Длина `shortName`
  в API — до 63 символов, SDK её не проверяет.
- Списки (кампании, группы, креативы, рекламодатели, договоры): SDK по-прежнему передаёт `limit`
  и `page`, хотя в API они стали необязательными.
- Описания методов: баланс в рублях — целые рубли без копеек (точная сумма — `*Kopeks`); форматы ИНН,
  КПП и ОГРН рекламодателя; значения по умолчанию `isReportingRequired` и `isFundsAllocationToPrincipal`
  в договоре; тестовые сущности песочницы создаются асинхронно.
- Query-параметры передаются в пути запроса; `HttpClientInterface` не изменился.

### Deprecated
- `Creative::getOriginUrl()` — поле `originUrl` устарело в API, ссылка креатива — `getLink()`.

## [1.5.1] — 2026-11-25

Синхронизация с публичным swagger 1.5.1 (включает изменения 1.5.0).

Изменения API:

- [2026-11-23](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-11-23) — swagger 1.5.1, конверсии в статистике;
- [2026-11-16](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-11-16) — swagger 1.5.0, единый лимит длины `name`.

### Added
- Конверсии в статистике кампании и групп: параметр `$includeConversions = false` у
  `StatisticsResource::campaign()` и `groups()`. `StatsData::getConversions()` возвращает
  `?Conversions`: `getContacts()`, `getSubscriptions()` (`?ConversionData`, только click-in),
  `getGoalHits()`, `getCpaKopeks()`, `getCr()` (null — значения нет, 0 — ноль), `getGoalType()`
  и `getCustomGoal()` (главная цель click-out кампании). Без параметра запрос не меняется.
  У креативов `getConversions()` всегда null.
- Enum `ConversionGoalType` (`contacts`, `subscriptions`, `customGoal`); неизвестное значение
  возвращается строкой как есть.

### Changed
- `StatisticsResource::groups()` и `creatives()` проверяют число ID до запроса: от 1 до 5000,
  иначе `ValidationException`. Раньше API отвечал на пустой список ошибкой 400; больше 5000 ID
  API теперь тоже отклоняет.
- Лимит 99 символов у `name` кампаний, групп и креативов (swagger 1.5.0) методов SDK
  не касается: методов создания и изменения имени в SDK нет.

## [1.4.0] — 2026-11-13

Синхронизация с публичным swagger 1.4.0. Версия SDK теперь совпадает с версией публичного API:
`Client::VERSION` и `Client::API_VERSION` равны `info.version` в `openapi.json`.

Изменения API:

- [2026-10-20](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-10-20) — swagger 1.4.0;
- [2026-10-19](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-10-19);
- [2026-09-30](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-09-30) — swagger 1.3.0;
- [2026-09-04](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-09-04) — swagger 1.2.1;
- [2026-08-24](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-08-24) — swagger 1.2.0;
- [2026-07-22](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-07-22) — swagger 1.1.1;
- [2026-06-30](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-06-30) — swagger 1.1.0;
- [2026-06-06](https://www.avito.ru/developers/api-catalog/ads/changelog#info/2026-06-06).

### Added
- Константы `Client::VERSION` и `Client::API_VERSION`; копия спецификации `openapi.json` в корне
  репозитория; шаг CI `composer check-version` (версия SDK == `API_VERSION` == `openapi.json`).
- User-Agent `avito-ads-sdk-php/<версия>` в запросах к API и в запросе токена; опция
  `Configuration::withUserAgent()` и класс `AvitoAds\Http\UserAgent`.
- `ConflictException` (HTTP 409) — наследник `ApiException`; бросается, в частности, методами
  `GroupResource::changeBudget()` и `changePrice()` при конфликте версий группы.
- Денежные поля в копейках: `Balance::getBalanceKopeks()`, `getBonusBalanceKopeks()`,
  `StatsData::getSpendKopeks()`, `getSpendBonusKopeks()`, `Campaign::getBudgetKopeks()`,
  `Group::getBudgetKopeks()`, `getPriceKopeks()`.
- Кампания: `getBudgetFrequency()` (`daily`/`entirePeriod`/`mixed`, enum `CampaignBudgetFrequency`),
  `getPerformanceAdditionalAgreementId()`.
- Кампания, группа, креатив: `getStatusReasons()` (список кодов, `[]` если причин нет) и
  `getTopStatusReason()` (`""`, если главная причина не определена).
- Статусы кампании `will_launch_soon`, `partially_active`, `will_stop_soon`, `pausing`, `unpausing`;
  статусы креатива `will_launch_soon`, `pausing`, `unpausing`.
- Группа: `getFrequencyRules()` (модель `FrequencyRule`, enum `FrequencyPeriod`),
  `getBudgetFrequency()` (enum `BudgetFrequency`: `daily`/`entirePeriod`), а также `getActions()`,
  `getActivitySchedule()`, `getAudienceType()`, `getFormat()`, `getPace()`, `getPeriodStartAt()`,
  `getPeriodEndAt()`, `getPeriodTimezone()`, `getPriceControl()`, `getScheduleType()`, `getStartAsap()`,
  `getUserId()` и восемь `getTargeting*Ids()`. Новые enum: `GroupFormat`, `AudienceType`, `Paces`,
  `GroupPriceControl`, `ScheduleType`.
- Креатив: `getKktuFields()` (модель `KktuFieldValue`), `getLandingId()`, `getOriginUrl()`,
  `getPreviewUrl()`, `getUserId()`.
- Договор: `isAgentActingForPublisher()`, `isCreativeReporter()`.
- Песочница: `CreatedAccount::getWarnings()`; ответ `207 Multi-Status` (аккаунт создан, часть тестовых
  данных не подготовилась) обрабатывается как успех.
- Модель `CampaignStatistic`: статистика кампании с `getPaymentModel()` и `getCampaignType()`.

### Changed
- Значения перечислений в ответах не проверяются: неизвестные статусы, `budgetFrequency` и коды причин
  возвращаются строками как есть. Проверка по enum — только для входных параметров.
- `Campaign::getBudget()` (как и новый `getBudgetKopeks()`) возвращает `null`, если суммы нет
  (кампания с `budgetFrequency: mixed`), и `0` для пустой кампании.
- `CampaignStatisticResult::getCampaign()` возвращает `CampaignStatistic` (подкласс `EntityStatistic`);
  `EntityStatistic` больше не `final`.

### Deprecated
- `Creative::getLegalInfo()` — поле `legalInfo` устарело в swagger 1.2.0, используйте `getKktuFields()`.
- `Group::getFrequencyCount()` и `getFrequencyPeriod()` — сохраняются для совместимости и соответствуют
  первому правилу, используйте `getFrequencyRules()`.
- `EntityStatistic::getPaymentModel()` и `getCampaignType()` — этих полей нет в статистике групп и
  креативов, используйте `CampaignStatistic`.

### Breaking
- `AccountResource::createSandboxAccount()`: `legalType` обязателен (как в swagger) и проверяется по
  `LegalType`, `actualAddress` стал необязательным. Новый порядок параметров: `inn, shortName, longName,
  ogrn, legalAddress, legalType, contact, actualAddress = null, kpp = null`.
- User-Agent: вместо стандартного UA Guzzle SDK отправляет `avito-ads-sdk-php/<версия>`;
  пользовательский User-Agent теперь дополняется меткой SDK, а не заменяет её.
- Изменения swagger, ломающие клиентов API (методов SDK не затрагивают): из `BudgetFrequency` удалено
  значение `weekly` (1.2.1); входные `frequencyCount`/`frequencyPeriod` при создании группы заменены на
  `frequencyRules`.

## Первая версия (dev-main, без тега)

### Added
- Первый релиз клиента API Авито Реклама.
- Ресурсы: аккаунт и баланс, дочерние аккаунты и переводы средств/бонусов,
  рекламодатели, договоры (с `ContractBuilder`), кампании, группы, креативы,
  статистика, пользователи.
- OAuth2 `client_credentials` с кэшированием и автоматическим обновлением токена.
- Окружения production и sandbox.
- Автоматические повторы при `429`/`5xx` и обновление токена при `401`.
- Типизированные модели и исключения.
- Постраничная выборка и обход всех страниц через `iterate()`.
- Интеграции с Laravel, Symfony и CodeIgniter 4.
- Модульные тесты (PHPUnit) и опциональные интеграционные тесты против песочницы.
