# Avito Ads PHP Client

- [Об Авито Реклама](http://avito.ru/ads)
- [Возможности API Авито Реклама](https://ads-help.avito.com/external/api)
- [Техническая документация API](https://developers.avito.ru/api-catalog/ads/documentation)

PHP-клиент для API **Авито Реклама** (Avito Ads API).

Библиотека закрывает все основные методы API: аккаунт и баланс, дочерние аккаунты и переводы средств, рекламодателей, договоры, кампании, группы объявлений, креативы, статистику, счётчики сайтов и их цели, управление пользователями. Транспорт построен на [Guzzle](https://docs.guzzlephp.org/), авторизация — OAuth2 `client_credentials` с автоматическим обновлением и кэшированием токена, а также повторными попытками при ошибках `429` и `5xx`.

## Версия

Версия SDK = версия публичного API Авито Рекламы (swagger), которую он реализует. Текущая — **1.8.0**.
Спецификация лежит в корне репозитория (`openapi.json`), версии доступны в коде:

```php
echo \AvitoAds\Client::VERSION;      // версия SDK, 1.8.0
echo \AvitoAds\Client::API_VERSION;  // версия swagger, 1.8.0
```

## Возможности

- Поддержка **PHP 7.4+ и PHP 8.x**.
- OAuth2 `client_credentials`: автоматическое получение, кэширование и обновление токена.
- Раздельные окружения: **production** и **sandbox** (песочница).
- Автоматические повторы при `429`/`5xx` с экспоненциальной задержкой и учётом заголовка `Retry-After`; однократное обновление токена и повтор при `401`.
- Типизированные модели ответов и типизированные исключения по кодам ошибок.
- Постраничная выборка с удобным перебором всех страниц через генератор.
- Чтение остатка лимита из заголовка `Api-Point-Balance`.
- Терпимость к расширению API: неизвестные статусы и коды причин в ответах не вызывают ошибку.

## Требования

- PHP >= 7.4
- Расширение `ext-json`
- `guzzlehttp/guzzle` ^7.0

## Установка

```bash
composer require avito-tech/avito-ads-sdk-php
```

## Быстрый старт

```php
use AvitoAds\Client;
use AvitoAds\Configuration;

$config = Configuration::create(
    'ВАШ_CLIENT_ID',
    'ВАШ_CLIENT_SECRET',
    123456789            // accountID — идентификатор рекламного аккаунта
)->production();         // ->sandbox() для песочницы

$client = new Client($config);

// Баланс аккаунта (в рублях)
$balance = $client->account()->getBalance();
echo $balance->getBalance(), ' ₽, бонусы: ', $balance->getBonusBalance(), PHP_EOL;
```

`accountID` — это идентификатор аккаунта, к которому привязан токен; он задаётся один раз в конфигурации и подставляется во все запросы автоматически.

## Конфигурация

Объект `Configuration` неизменяемый: все методы `with*()` возвращают новый экземпляр.

```php
$config = Configuration::create($clientId, $clientSecret, $accountId)
    ->sandbox()                      // или ->production()
    ->withTimeout(30.0)              // таймаут запроса, сек
    ->withConnectTimeout(10.0)       // таймаут соединения, сек
    ->withMaxRetries(4)              // макс. число повторов при 429/5xx
    ->withRetryBaseDelay(1000)       // базовая задержка повтора, мс
    ->withTokenLeeway(60)            // запас на досрочное обновление токена, сек
    ->withUserAgent('my-app/1.0');   // свой User-Agent (метка SDK дописывается)
```

### User-Agent

SDK отправляет заголовок `User-Agent: avito-ads-sdk-php/<версия>` во все запросы к API и в запрос токена. По этой метке API понимает, что запрос пришёл из PHP SDK.

Собственный User-Agent метку не заменяет: SDK дописывает её через пробел. Если метка уже есть в строке, второй раз она не добавляется.

```php
$config = $config->withUserAgent('my-app/1.0');
echo $config->getUserAgent(); // my-app/1.0 avito-ads-sdk-php/1.8.0
```

### Окружения

| Окружение | Базовый адрес API |
|---|---|
| `production()` | `https://api.avito.ru/ads/` |
| `sandbox()` | `https://api.avito.ru/ads-sandbox/` |

Эндпоинт получения токена общий для обоих окружений: `https://api.avito.ru/token`.

## Хранение и обновление токена

Токен запрашивается автоматически при первом обращении и переиспользуется до истечения срока. По умолчанию он хранится в памяти процесса. Чтобы переживать перезапуски и переиспользоваться между запросами, передайте PSR-16 кэш:

```php
$config = Configuration::create($clientId, $clientSecret, $accountId)
    ->production()
    ->withCache($psr16Cache); // любой PSR-16 (Symfony Cache, Laravel cache и т.п.)
```

Можно задать и собственное хранилище, реализовав `AvitoAds\Auth\Storage\TokenStorageInterface`, и передать его через `withTokenStorage()`.

## Права ключа

Права API-ключа выбираются в кабинете (**Аккаунт → API**) при создании или изменении ключа; в запросе токена их передавать не нужно. Окончание `.read` — чтение, `.write` — изменение. Право `public` есть у любого действующего ключа аккаунта, которому доступен API. Если ключу не хватает права, API отвечает `403` — SDK бросает `AccessDeniedException`. Право указано и в описании каждого метода SDK.

| Метод SDK | Право |
|---|---|
| `account()->get()`, `account()->getEntityTree()` | `public` |
| `account()->createSandboxAccount()` | не проверяется (только песочница) |
| `account()->getBalance()` | `billing.read` |
| `childAccounts()->list()`, `users()->list()` | `account.read` |
| `childAccounts()->listWithBalances()` | `account.read` **и** `billing.read` |
| `childAccounts()->createNonpayerChild()`, `users()->add()`, `users()->setRole()`, `users()->delete()` | `account.write` |
| `childAccounts()->transferFunds()`, `childAccounts()->transferBonus()` | `billing.write` |
| `advertisers()->list()`/`iterate()`, `contracts()->list()`/`iterate()` | `advertiser.read` |
| `advertisers()->create()`, `contracts()->create()` | `advertiser.write` |
| `campaigns()`, `groups()`, `creatives()` — `list()`/`iterate()` | `campaign.read` |
| `groups()->changeBudget()`, `groups()->changePrice()` | `campaign.write` |
| `statistics()->campaign()`, `groups()`, `creatives()` | `stats.read` |
| `counters()->list()`/`iterate()`, `counters()->listGoals()`/`iterateGoals()` | `counter.read` |
| `counters()->create()`/`update()`, `counters()->createGoal()`/`updateGoal()` | `counter.write` |

Например, для выгрузки статистики по известным ID кампаний достаточно `stats.read`; если интеграция ищет кампании через `campaigns()->list()`, добавьте `campaign.read`.

## Работа с методами API

Все группы методов доступны через ресурсы клиента.

### Аккаунт

```php
$account = $client->account()->get();
echo $account->getShortName(), ' / ИНН ', $account->getInn(), PHP_EOL;

$balance = $client->account()->getBalance();
echo $balance->getBalance(), ' ₽ (целые рубли), точно: ', $balance->getBalanceKopeks(), ' коп.', PHP_EOL;
```

Дерево кампаний, групп и креативов — только ID и названия. Без аргумента — все кампании аккаунта, с массивом ID — только они (передавайте не больше ~1000 ID за вызов):

```php
$tree = $client->account()->getEntityTree();          // все кампании аккаунта
$tree = $client->account()->getEntityTree([75, 76]);  // только кампании 75 и 76

foreach ($tree->getCampaigns() as $campaign) {
    echo $campaign->getId(), ' ', $campaign->getName(), PHP_EOL;
    foreach ($campaign->getGroups() as $group) {
        echo '  ', $group->getId(), ' ', $group->getName(), ' — креативов: ', count($group->getCreatives()), PHP_EOL;
    }
}
```

### Дочерние аккаунты и переводы

```php
$children = $client->childAccounts()->list();
foreach ($children as $child) {
    echo $child->getId(), ' ', $child->getShortName(), PHP_EOL;
}

// Создать дочерний аккаунт-непокупатель (название — до 63 символов).
// Второй параметр — разрешить рекламировать родительский аккаунт, по умолчанию true.
$created = $client->childAccounts()->createNonpayerChild('ООО Дочка');
$created = $client->childAccounts()->createNonpayerChild('ООО Дочка 2', false);

// Перевести средства / бонусы (сумма не менее 1)
$client->childAccounts()->transferFunds($accountIdTo = 987654321, 5000);
$client->childAccounts()->transferBonus($accountIdTo = 987654321, 100);
```

### Рекламодатели

```php
use AvitoAds\Enum\LegalType;
use AvitoAds\Enum\LegalRole;

$created = $client->advertisers()->create(
    inn: '7712345678',           // именованные аргументы доступны на PHP 8+
    shortName: 'ООО Реклама',
    longName: 'Общество с ограниченной ответственностью «Реклама»',
    ogrn: '1177746123456',
    legalAddress: 'г. Москва, ул. Примерная, д. 1',
    actualAddress: 'г. Москва, ул. Примерная, д. 1',
    legalRole: LegalRole::ADVERTISER,
    legalType: LegalType::UL,
    kpp: '771701001'
);

$advertisers = $client->advertisers()->list();
```

На PHP 7.4 используйте позиционные аргументы в том же порядке.

### Договоры

Для создания договора удобно использовать `ContractBuilder` — он проверяет обязательные поля по типу договора и бросает понятное исключение валидации ещё до запроса. Правила — как в таблице документации API «Что обязательно по типу»:

| Тип | Обязательно | Нельзя |
|---|---|---|
| `service` | `subject`, `date` | `cid` |
| `intermediary` | `subject`, `object`, `date` | `cid` |
| `external` | `cid` | `parentId`, `number`, `subject`, `object` |

Номер договора `number()` для `service` и `intermediary` необязателен. Флаги `reportingRequired()` и `fundsAllocationToPrincipal()` необязательны: не заданный флаг не передаётся, и API подставляет `false`.

```php
use AvitoAds\Resource\ContractBuilder;
use AvitoAds\Enum\ContractCounterpartyType;

// Посреднический договор
$builder = ContractBuilder::intermediaryContract()
    ->advertiser(987654321)
    ->counterpartyType(ContractCounterpartyType::DIRECT_WITH_ADVERTISER)
    ->subject('mediation')
    ->object('commercial')
    ->reportingRequired(true)
    ->fundsAllocationToPrincipal(false)
    ->date('2025-01-15')
    ->number('ДА-2025/01')
    ->intermediary([
        'shortName' => 'ООО Реклама',
        'longName' => 'Общество с ограниченной ответственностью «Реклама»',
        'inn' => '7712345678',
        'ogrn' => '1177746123456',
        'kpp' => '771701001',
        'legalAddress' => 'г. Москва, ул. Примерная, д. 1',
        'actualAddress' => 'г. Москва, ул. Примерная, д. 1',
        'legalType' => 'ul',
    ]);

$created = $client->contracts()->create($builder);
echo 'ID договора: ', $created->getId(), PHP_EOL;
```

Доступны быстрые конструкторы `ContractBuilder::service()`, `ContractBuilder::intermediaryContract()` и `ContractBuilder::external('CID')`. Дополнительное соглашение (кроме `external`) создаётся указанием `->parentId(...)` (поле `intermediary` при этом передавать нельзя).

В `create()` можно передать и готовый массив тела запроса — тогда клиентская валидация не выполняется.

```php
$contracts = $client->contracts()->list();
```

### Кампании, группы, креативы

```php
$campaigns = $client->campaigns()->list();
foreach ($campaigns as $campaign) {
    echo $campaign->getId(), ' ', $campaign->getName(), ' [', $campaign->getStatus(), "]\n";
}

$groups = $client->groups()->list();
$creatives = $client->creatives()->list();

// Изменение бюджета и ставки группы (только для ручного управления ставкой; значение не менее 1)
$client->groups()->changeBudget($groupId = 555, 100000);
$client->groups()->changePrice($groupId = 555, 25);
```

#### Причины статуса

У кампаний, групп и креативов есть `getStatusReasons()` — все коды причин текущего статуса (`[]`, если причин нет) — и `getTopStatusReason()` — главная причина (`""`, если не определена, даже когда список не пуст). API может добавлять новые коды и статусы: SDK возвращает их строками как есть, без ошибки.

```php
use AvitoAds\Enum\CampaignStatus;

foreach ($client->campaigns()->iterate() as $campaign) {
    if ($campaign->getStatus() === CampaignStatus::PARTIALLY_ACTIVE) {
        echo 'Главная причина: ', $campaign->getTopStatusReason() ?: 'не определена', PHP_EOL;
        echo 'Все причины: ', implode(', ', $campaign->getStatusReasons()), PHP_EOL;
    }
}
```

#### Стратегия, цели и посадочная страница

У кампании есть стратегия `getCampaignStrategy()` (`CampaignStrategy`: `maxClicks`, `maxConversion`, `maxImpressions`, `maxReach`), сохранённые цели `getGoals()` (`null` — цели не заданы) и посадочная страница `getLanding()` (`null` — не задана). Посадочная есть и у креатива. Ссылка креатива — `Creative::getLink()`; `getOriginUrl()` устарел.

```php
use AvitoAds\Enum\CampaignStrategy;

if ($campaign->getCampaignStrategy() === CampaignStrategy::MAX_CONVERSION) {
    $goals = $campaign->getGoals();
    $clickIn = $goals !== null ? $goals->getClickIn() : [];   // типы действий на Авито, строки
    $clickOut = $goals !== null ? $goals->getClickOut() : []; // ID целей счётчика
}

$landing = $campaign->getLanding();
if ($landing !== null) {
    echo $landing->getLink(), ' (', $landing->getTargetType(), ')', PHP_EOL; // LandingTargetType: external, item, …
}

$values = $creative->getKktuFieldValues(); // ['ID поля' => 'значение', …]; прежнее представление — getKktuFields()
```

#### Ставка группы

`Group::getBidding()` — режим ставки (`GroupBiddingMode`: `manual`, `autoBid`), режим автоставки (`GroupAutoBidMode`: `minBid`, `maxBid`) и ставка `getPrice()` в рублях с копейками (`?float`; для `minBid` — `null`).

```php
use AvitoAds\Enum\GroupBiddingMode;

$bidding = $group->getBidding();
if ($bidding !== null && $bidding->getMode() === GroupBiddingMode::AUTO_BID) {
    echo $bidding->getAutoBidMode(), ' ', $bidding->getPrice() ?? 'без ставки', PHP_EOL;
}
```

#### Бюджет кампании: null — это не 0

`Campaign::getBudget()` и `getBudgetKopeks()` возвращают `?int`. У кампании, где одновременно есть группы с дневным бюджетом и бюджетом на весь период (`getBudgetFrequency() === 'mixed'`), суммы нет — вернётся `null`. У пустой кампании бюджет равен `0`.

```php
use AvitoAds\Enum\CampaignBudgetFrequency;

$budget = $campaign->getBudgetKopeks();
if ($budget === null) {
    // CampaignBudgetFrequency::MIXED: смотрите бюджеты групп
} else {
    printf('%.2f ₽ (%s)%s', $budget / 100, $campaign->getBudgetFrequency(), PHP_EOL);
}
```

Денежные поля доступны и в копейках: `Balance::getBalanceKopeks()`, `StatsData::getSpendKopeks()`, `Group::getBudgetKopeks()`, `Group::getPriceKopeks()` и др.

#### Частотные ограничения группы

Частотность группы задаётся списком правил `getFrequencyRules()`: «не более `count` показов за `period`» (`no_limit`, `day`, `week`, `month`). Старые `getFrequencyCount()`/`getFrequencyPeriod()` устарели и соответствуют первому правилу.

```php
foreach ($group->getFrequencyRules() as $rule) {
    echo $rule->getCount(), ' показов / ', $rule->getPeriod(), PHP_EOL;
}
```

#### Конфликт при изменении бюджета или ставки

Если группа изменилась параллельно, `changeBudget()`/`changePrice()` бросают `ConflictException` (HTTP 409). Перечитайте группу и повторите изменение.

```php
use AvitoAds\Exception\ConflictException;

try {
    $client->groups()->changeBudget($groupId, 100000);
} catch (ConflictException $e) {
    // группа изменилась: перечитать и повторить
}
```

### Статистика

Период не может превышать 100 дней; даты — в формате `YYYY-MM-DD`; в запросах по группам и креативам — от 1 до 5000 ID. Эти ограничения проверяются на стороне клиента.

```php
$stats = $client->statistics()->campaign($campaignId = 555, '2025-01-01', '2025-01-31');
$total = $stats->getCampaign()->getTotalData();
echo 'Показы: ', $total->getViews(), ', клики: ', $total->getClicks(), PHP_EOL;

echo 'Модель оплаты: ', $stats->getCampaign()->getPaymentModel(), PHP_EOL; // CampaignStatistic

$byGroups = $client->statistics()->groups($campaignId, '2025-01-01', '2025-01-31', [101, 102]);
$byCreatives = $client->statistics()->creatives($campaignId, '2025-01-01', '2025-01-31', [201, 202]);
```

Конверсии кампании и групп запрашиваются последним параметром `$includeConversions` (по умолчанию `false`). У креативов API их не возвращает.

```php
$stats = $client->statistics()->campaign($campaignId, '2025-01-01', '2025-01-31', true);
$conversions = $stats->getCampaign()->getTotalData()->getConversions(); // null — данных нет
if ($conversions !== null) {
    $contacts = $conversions->getContacts();     // контакты, только click-in
    $goal = $conversions->getCustomGoal();       // главная цель, только click-out
    $goalHits = $conversions->getGoalHits();     // события этой цели
    $cpa = $conversions->getCpaKopeks();         // ?int: null — нет значения, 0 — ноль
    $type = $conversions->getGoalType();         // ConversionGoalType: contacts / subscriptions / customGoal
}

$byGroups = $client->statistics()->groups($campaignId, '2025-01-01', '2025-01-31', [101, 102], true);
```

### Счётчики и цели

Счётчик собирает события сайта, цели счётчика — события, которые считаются конверсиями. Лимит каждого метода — **10 запросов в минуту** (у остальных методов API — порядка 500): при ответе `429` SDK ждёт и повторяет запрос, а если лимит не освободился за отведённые повторы, бросает `RateLimitException`.

```php
use AvitoAds\Enum\CounterGoalTargetType;
use AvitoAds\Model\CounterGoalCondition;

// Счётчики аккаунта: limit 1–200 (по умолчанию 100), page; иконки сайтов — list(100, 1, true)
foreach ($client->counters()->list() as $counter) {
    echo $counter->getId(), ' ', $counter->getName(), ' ', $counter->getMainDomain(),
        ' [', $counter->getStatus(), '] ',                      // CounterStatus: active, no_data, unknown
        $counter->getLastEventAt() ?? 'событий не было', PHP_EOL;
}

$counterId = 3771894;

// Создать цель JS-события
$goalId = $client->counters()->createGoal(
    $counterId,
    'Отправка формы',
    CounterGoalTargetType::APPLICATION_FILLING_OUT,
    CounterGoalCondition::jsEvent('form_sent')
);

// Переименовать цель (условие срабатывания не меняется)
$client->counters()->updateGoal($counterId, $goalId, 'Заявка с сайта');

// Все цели счётчика
foreach ($client->counters()->iterateGoals($counterId) as $goal) {
    $condition = $goal->getOccurrenceCondition();
    echo $goal->getId(), ' ', $goal->getName(), ' (', $goal->getTargetType(), ', ',
        $condition !== null ? $condition->getOccurrenceType() : '—', ')', PHP_EOL;
}
```

Условие срабатывания цели — один из трёх вариантов: `CounterGoalCondition::pageView('https://example.com/thanks*')` (просмотр страницы по маске URL), `jsEvent('form_sent')` (JS-событие) или `visit()` (визит). Можно передать и массив условия — он уйдёт в API как есть. Цель «Визит» API создаёт вместе со счётчиком, цели электронной торговли — сам при получении событий. Тип цели — `CounterGoalTargetType` или строка: SDK значение не проверяет.

Создание и изменение счётчика:

```php
$counterId = $client->counters()->create('https://example.com', 'Мой сайт'); // без имени — заголовок сайта или домен

// null — не менять; false у ecomEnabled выключает сбор событий электронной торговли
$client->counters()->update($counterId, 'Новое имя');
$client->counters()->update($counterId, null, true, 'myDataLayer');
```

- `update()` и `updateGoal()` отправляют только заданные (не `null`) поля; если не задано ни одного, SDK бросает `ValidationException` до запроса. Имя слоя данных можно заменить, но нельзя сбросить к имени по умолчанию.
- API не возвращает общее число счётчиков и целей: `getTotal()` — 0, `hasTotal()` — `false`, а `hasNextPage()` — `true`, если страница заполнена полностью. `iterate()` и `iterateGoals()` запрашивают страницы по 200 записей, пока страница заполнена.
- `null` у `getLastEventAt()`, `getFavicon()`, `isEcomEnabled()`, `getDataLayerName()` и полей условия — «значения нет», это не `false` и не пустая строка. Иконка сайта приходит только при `list($limit, $page, true)` или `iterate($limit, true)`.
- Статус цели `getStatus()` и тип события `getOccurrenceType()` — строки; известные значения — в `CounterGoalStatus` и `CounterGoalOccurrenceType`.

### Пользователи

```php
use AvitoAds\Enum\UserRole;

$users = $client->users()->list();
$client->users()->add($userId = 42, UserRole::ADMIN);
$client->users()->setRole($userId = 42, UserRole::VIEWER);
$client->users()->delete($userId = 42);
```

## Постраничная выборка

Методы `list()` возвращают `PaginatedResult` (реализует `Countable` и `IteratorAggregate`).

```php
$result = $client->campaigns()->list($filter = null, $limit = 50, $page = 1);

echo 'Всего: ', $result->getTotal(), PHP_EOL;
echo 'Остаток лимита API: ', $result->getApiPointBalance(), PHP_EOL;

foreach ($result as $campaign) {
    // ...
}

if ($result->hasNextPage()) {
    $next = $client->campaigns()->list(null, 50, 2);
}
```

Списки счётчиков и целей общее число записей не возвращают (`hasTotal()` — `false`, `getTotal()` — 0): следующая страница есть, если текущая заполнена полностью. Размер их страницы — до 200, см. «Счётчики и цели».

Чтобы обойти все страницы автоматически, используйте `iterate()` — он возвращает генератор и подгружает страницы по мере необходимости:

```php
foreach ($client->campaigns()->iterate() as $campaign) {
    echo $campaign->getName(), PHP_EOL;
}
```

## Фильтры

Фильтры можно задавать массивом или объектом-фильтром с проверкой имён полей.

```php
use AvitoAds\Model\Filter\CampaignsFilter;
use AvitoAds\Model\Filter\DateRange;
use AvitoAds\Enum\CampaignStatus;

$filter = CampaignsFilter::create()
    ->statuses([CampaignStatus::ACTIVE, CampaignStatus::PARTIALLY_ACTIVE, CampaignStatus::WILL_STOP_SOON])
    ->contractIds([10, 20])
    ->createdAt(new DateRange('2026-06-01', '2026-06-30'));

$campaigns = $client->campaigns()->list($filter);
```

## Обработка ошибок

Все исключения реализуют интерфейс `AvitoAds\Exception\AvitoAdsException`.

| HTTP | Исключение |
|---|---|
| 400 | `BadRequestException` |
| 401 | `AuthenticationException` |
| 403 | `AccessDeniedException` (аккаунту недоступен API, ключ выпущен для другого аккаунта или ключу не хватает права метода — см. «Права ключа») |
| 404 | `NotFoundException` |
| 409 | `ConflictException` (конфликт версий группы в `changeBudget()`/`changePrice()`) |
| 429 | `RateLimitException` (метод `getRetryAfter()`) |
| 5xx | `ServerException` |
| сеть/таймаут | `NetworkException` |

```php
use AvitoAds\Exception\RateLimitException;
use AvitoAds\Exception\ApiException;

try {
    $client->account()->getBalance();
} catch (RateLimitException $e) {
    // превышен лимит запросов
    $retryAfter = $e->getRetryAfter();
} catch (ApiException $e) {
    echo $e->getStatusCode(), ' ', $e->getErrorCode(), ': ', $e->getMessage();
}
```

Ошибки валидации на стороне клиента (неверный период статистики, сумма перевода меньше 1, неизвестная роль и т. п.) бросают `AvitoAds\Exception\ValidationException`.

## Лимиты и повторы

API ограничивает частоту запросов (порядка 500 в минуту; у методов счётчиков и целей — 10 в минуту на метод). Клиент автоматически повторяет запросы при `429` и `5xx` с экспоненциальной задержкой и учитывает заголовок `Retry-After`. Остаток лимита доступен из заголовка `Api-Point-Balance` (например, через `PaginatedResult::getApiPointBalance()`).

## Интеграция с Laravel

Service Provider обнаруживается автоматически (package discovery). Опубликуйте конфигурацию:

```bash
php artisan vendor:publish --tag=avito-ads-config
```

Задайте переменные окружения в `.env`:

```dotenv
AVITO_ADS_CLIENT_ID=ваш_client_id
AVITO_ADS_CLIENT_SECRET=ваш_client_secret
AVITO_ADS_ACCOUNT_ID=123456789
AVITO_ADS_ENVIRONMENT=production
```

Используйте через контейнер, внедрение зависимостей или фасад:

```php
use AvitoAds\Client;
use AvitoAds\Integration\Laravel\AvitoAdsFacade as AvitoAds;

$balance = app(Client::class)->account()->getBalance();
// или
$balance = AvitoAds::account()->getBalance();
```

По умолчанию для хранения токена используется стандартный кэш Laravel.

## Интеграция с Symfony

Подключите бандл в `config/bundles.php`:

```php
return [
    // ...
    AvitoAds\Integration\Symfony\AvitoAdsBundle::class => ['all' => true],
];
```

Настройте `config/packages/avito_ads.yaml`:

```yaml
avito_ads:
    client_id: '%env(AVITO_ADS_CLIENT_ID)%'
    client_secret: '%env(AVITO_ADS_CLIENT_SECRET)%'
    account_id: '%env(int:AVITO_ADS_ACCOUNT_ID)%'
    environment: 'production'
    # cache_service: 'cache.app'  # необязательный PSR-16 сервис для токена
```

Внедряйте `AvitoAds\Client` в свои сервисы и контроллеры:

```php
use AvitoAds\Client;

public function __construct(private readonly Client $avitoAds) {}
```

> Для регистрации сервисов используется `addMethodCall(..., returnsClone: true)`, доступный в Symfony 5.1+.

## Интеграция с CodeIgniter 4

Скопируйте конфиг `AvitoAds\Integration\CodeIgniter\AvitoAds` в `app/Config/` (или унаследуйтесь от него) и задайте значения через `.env`:

```dotenv
avitoAds.clientId = "ваш_client_id"
avitoAds.clientSecret = "ваш_client_secret"
avitoAds.accountId = 123456789
avitoAds.environment = "production"
```

Зарегистрируйте сервис в `app/Config/Services.php`:

```php
public static function avitoAds(bool $getShared = true): \AvitoAds\Client
{
    return \AvitoAds\Integration\CodeIgniter\Services::avitoAds($getShared);
}
```

И используйте:

```php
$client = service('avitoAds');
$balance = $client->account()->getBalance();
```

## Песочница

Создание тестового аккаунта доступно только в песочнице. `legalType` обязателен, `actualAddress` — нет (по умолчанию API берёт юридический адрес):

```php
use AvitoAds\Enum\LegalType;

$config = Configuration::create($clientId, $clientSecret, $accountId)->sandbox();
$client = new Client($config);

$created = $client->account()->createSandboxAccount(
    inn: '7712345678',
    shortName: 'Тестовый аккаунт',
    longName: 'Полное наименование',
    ogrn: '1177746123456',
    legalAddress: 'г. Москва, ул. Примерная, д. 1',
    legalType: LegalType::UL,
    contact: ['name' => 'Иван Иванов', 'phone' => '+79001234567']
);
```

Вместе с аккаунтом API готовит тестовые кампании, группы и креативы. Если часть данных не подготовилась, API отвечает `207 Multi-Status`: аккаунт создан, а причины — в предупреждениях.

```php
foreach ($created->getWarnings() as $warning) {
    echo 'Предупреждение: ', $warning, PHP_EOL;
}
```

## Тестирование

```bash
composer install
composer test          # модульные тесты (PHPUnit)
composer phpstan       # статический анализ
composer cs            # проверка стиля кода (PSR-12)
composer check-version # версия SDK == API_VERSION == openapi.json
```

Интеграционные тесты против реальной песочницы по умолчанию пропускаются. Чтобы запустить их:

```bash
AVITO_ADS_RUN_INTEGRATION=1 \
AVITO_ADS_CLIENT_ID=... \
AVITO_ADS_CLIENT_SECRET=... \
AVITO_ADS_ACCOUNT_ID=... \
vendor/bin/phpunit --testsuite integration
```

## Лицензия

[MIT](LICENSE).
