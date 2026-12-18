<?php

declare(strict_types=1);

namespace AvitoAds\Resource;

use AvitoAds\Exception\InvalidResponseException;
use AvitoAds\Exception\ValidationException;
use AvitoAds\Http\ApiResponse;
use AvitoAds\Model\Counter;
use AvitoAds\Model\CounterGoal;
use AvitoAds\Model\CounterGoalCondition;
use AvitoAds\Model\Pagination\PaginatedResult;
use AvitoAds\Model\Pagination\ResultIterator;

/**
 * Счётчики сайтов и цели счётчиков.
 *
 * Лимит каждого метода — 10 запросов в минуту (у остальных методов API — порядка 500).
 * При ответе 429 транспорт повторяет запрос с паузой (учитывает `Retry-After`); если
 * лимит не освободился за отведённые повторы, бросается RateLimitException.
 *
 * Списки счётчиков и целей не возвращают общее число записей:
 * `PaginatedResult::getTotal()` — 0, `hasTotal()` — false, следующая страница есть,
 * если текущая заполнена полностью (`hasNextPage()`).
 */
final class CounterResource extends AbstractResource
{
    /** Наибольший размер страницы списков счётчиков и целей. */
    public const MAX_LIMIT = 200;

    /** Размер страницы по умолчанию для list() и listGoals() — как в API. */
    public const DEFAULT_LIMIT = 100;

    /**
     * Список счётчиков аккаунта (одна страница).
     *
     * GET /v1/account/{accountID}/pixel/counters
     *
     * Право ключа: `counter.read`. Лимит — 10 запросов в минуту.
     *
     * API не возвращает общее число счётчиков: getTotal() — 0, следующая страница есть,
     * если пришло ровно `$limit` счётчиков (hasNextPage()).
     *
     * @param int  $limit       размер страницы, 1–200
     * @param int  $page        номер страницы, от 1
     * @param bool $withFavicon вернуть иконки сайтов (Counter::getFavicon()); false — параметр не передаётся
     *
     * @return PaginatedResult<Counter>
     *
     * @throws ValidationException если limit или page вне допустимого диапазона
     */
    public function list(int $limit = self::DEFAULT_LIMIT, int $page = 1, bool $withFavicon = false): PaginatedResult
    {
        $this->assertPagination($limit, $page);

        return $this->fetchCounters($limit, $page, $withFavicon);
    }

    /**
     * Перебор всех счётчиков аккаунта по всем страницам.
     *
     * Право ключа: `counter.read`. Лимит — 10 запросов в минуту: при большом числе страниц
     * SDK ждёт и повторяет запрос по ответу 429, поэтому по умолчанию страница — 200 счётчиков.
     * Следующая страница запрашивается, пока приходит ровно `$limit` счётчиков.
     *
     * @param int  $limit       размер страницы, 1–200
     * @param bool $withFavicon вернуть иконки сайтов (Counter::getFavicon())
     *
     * @return \Generator<int, Counter>
     *
     * @throws ValidationException если limit вне допустимого диапазона (сразу при вызове)
     */
    public function iterate(int $limit = self::MAX_LIMIT, bool $withFavicon = false): \Generator
    {
        $this->assertPagination($limit, 1);

        return ResultIterator::iteratePages(function (int $page) use ($limit, $withFavicon): PaginatedResult {
            return $this->fetchCounters($limit, $page, $withFavicon);
        });
    }

    /**
     * Создаёт счётчик для сайта и возвращает его ID.
     *
     * POST /v1/account/{accountID}/pixel/counters
     *
     * Право ключа: `counter.write`. Лимит — 10 запросов в минуту.
     *
     * Вместе со счётчиком API создаёт цель «Визит». Длину и протокол SDK не проверяет:
     * правила проверяет API (ошибка — BadRequestException).
     *
     * @param string      $mainDomain основной домен сайта с протоколом `http` или `https`, до 100 символов
     * @param string|null $name       имя счётчика, до 100 символов; null — не передаётся, API возьмёт
     *                                заголовок сайта или домен
     *
     * @return int ID созданного счётчика
     */
    public function create(string $mainDomain, ?string $name = null): int
    {
        $body = ['mainDomain' => $mainDomain];
        if ($name !== null) {
            $body['name'] = $name;
        }

        $path = $this->countersPath();

        return $this->createdId($this->http->request('POST', $path, $body), 'POST', $path);
    }

    /**
     * Изменяет имя счётчика, сбор событий электронной торговли или имя слоя данных.
     *
     * PATCH /v1/account/{accountID}/pixel/counters/{counterID}
     *
     * Право ключа: `counter.write`. Лимит — 10 запросов в минуту.
     *
     * В запрос попадают только заданные поля; null — значение не меняется. Хотя бы одно
     * поле обязательно. Имя слоя данных можно заменить, но нельзя сбросить к имени
     * по умолчанию. API отвечает 204 без тела.
     *
     * @param string|null $name          новое имя счётчика, до 100 символов
     * @param bool|null   $ecomEnabled   включить (true) или выключить (false) сбор событий электронной торговли
     * @param string|null $dataLayerName новое имя слоя данных (dataLayer), до 100 символов
     *
     * @throws ValidationException если не задано ни одного поля (до запроса)
     */
    public function update(
        int $counterId,
        ?string $name = null,
        ?bool $ecomEnabled = null,
        ?string $dataLayerName = null
    ): void {
        $body = array_filter([
            'name' => $name,
            'ecomEnabled' => $ecomEnabled,
            'dataLayerName' => $dataLayerName,
        ], static function ($value): bool {
            return $value !== null;
        });
        if ($body === []) {
            throw new ValidationException(
                'Не задано ни одного поля для изменения счётчика: передайте name, ecomEnabled или dataLayerName.'
            );
        }

        $this->http->request('PATCH', $this->counterPath($counterId), $body);
    }

    /**
     * Список целей счётчика (одна страница).
     *
     * GET /v1/account/{accountID}/pixel/counters/{counterID}/goals
     *
     * Право ключа: `counter.read`. Лимит — 10 запросов в минуту.
     *
     * API не возвращает общее число целей: getTotal() — 0, следующая страница есть,
     * если пришло ровно `$limit` целей (hasNextPage()).
     *
     * @param int $limit размер страницы, 1–200
     * @param int $page  номер страницы, от 1
     *
     * @return PaginatedResult<CounterGoal>
     *
     * @throws ValidationException если limit или page вне допустимого диапазона
     */
    public function listGoals(int $counterId, int $limit = self::DEFAULT_LIMIT, int $page = 1): PaginatedResult
    {
        $this->assertPagination($limit, $page);

        return $this->fetchGoals($counterId, $limit, $page);
    }

    /**
     * Перебор всех целей счётчика по всем страницам.
     *
     * Право ключа: `counter.read`. Лимит — 10 запросов в минуту: при большом числе страниц
     * SDK ждёт и повторяет запрос по ответу 429, поэтому по умолчанию страница — 200 целей.
     * Следующая страница запрашивается, пока приходит ровно `$limit` целей.
     *
     * @param int $limit размер страницы, 1–200
     *
     * @return \Generator<int, CounterGoal>
     *
     * @throws ValidationException если limit вне допустимого диапазона (сразу при вызове)
     */
    public function iterateGoals(int $counterId, int $limit = self::MAX_LIMIT): \Generator
    {
        $this->assertPagination($limit, 1);

        return ResultIterator::iteratePages(function (int $page) use ($counterId, $limit): PaginatedResult {
            return $this->fetchGoals($counterId, $limit, $page);
        });
    }

    /**
     * Создаёт цель счётчика и возвращает её ID.
     *
     * POST /v1/account/{accountID}/pixel/counters/{counterID}/goals
     *
     * Право ключа: `counter.write`. Лимит — 10 запросов в минуту.
     *
     * Условие срабатывания удобно собирать конструкторами CounterGoalCondition::pageView(),
     * jsEvent() и visit(). Можно передать и готовый массив условия — он уходит как есть.
     * Цель «Визит» API создаёт вместе со счётчиком; цели электронной торговли API создаёт
     * сам при получении событий.
     *
     * @param string                                    $name       название цели, 1–100 символов
     * @param string                                    $targetType тип цели: см. \AvitoAds\Enum\CounterGoalTargetType;
     *                                                              SDK значение не проверяет
     * @param CounterGoalCondition|array<string, mixed> $condition  условие срабатывания
     *
     * @return int ID созданной цели
     *
     * @throws ValidationException если условие — не CounterGoalCondition и не массив (до запроса)
     */
    public function createGoal(int $counterId, string $name, string $targetType, $condition): int
    {
        if ($condition instanceof CounterGoalCondition) {
            $condition = $condition->toArray();
        }
        if (!is_array($condition)) {
            throw new ValidationException(sprintf(
                'Условие срабатывания цели должно быть CounterGoalCondition или массивом, передано: %s.',
                is_object($condition) ? get_class($condition) : gettype($condition)
            ));
        }

        $path = $this->goalsPath($counterId);
        $response = $this->http->request('POST', $path, [
            'name' => $name,
            'targetType' => $targetType,
            // Пустое условие уходит JSON-объектом `{}`, а не массивом `[]`.
            'occurrenceCondition' => $condition === [] ? new \stdClass() : $condition,
        ]);

        return $this->createdId($response, 'POST', $path);
    }

    /**
     * Изменяет название или тип цели счётчика. Условие срабатывания не меняется.
     *
     * PATCH /v1/account/{accountID}/pixel/counters/{counterID}/goals/{goalID}
     *
     * Право ключа: `counter.write`. Лимит — 10 запросов в минуту.
     *
     * В запрос попадают только заданные поля; null — значение не меняется. Хотя бы одно
     * поле обязательно. API отвечает 204 без тела.
     *
     * @param string|null $name       новое название цели
     * @param string|null $targetType новый тип цели: см. \AvitoAds\Enum\CounterGoalTargetType;
     *                                SDK значение не проверяет
     *
     * @throws ValidationException если не задано ни одного поля (до запроса)
     */
    public function updateGoal(int $counterId, int $goalId, ?string $name = null, ?string $targetType = null): void
    {
        $body = array_filter([
            'name' => $name,
            'targetType' => $targetType,
        ], static function ($value): bool {
            return $value !== null;
        });
        if ($body === []) {
            throw new ValidationException(
                'Не задано ни одного поля для изменения цели счётчика: передайте name или targetType.'
            );
        }

        $this->http->request('PATCH', $this->goalPath($counterId, $goalId), $body);
    }

    /**
     * @return PaginatedResult<Counter>
     */
    private function fetchCounters(int $limit, int $page, bool $withFavicon): PaginatedResult
    {
        $response = $this->http->request('GET', $this->withQuery($this->countersPath(), [
            'page' => $page,
            'limit' => $limit,
            'withFavicon' => $withFavicon ? true : null,
        ]));

        return $this->pageWithoutTotal($response, 'counters', $page, $limit, static function (array $row): Counter {
            return Counter::fromArray($row);
        });
    }

    /**
     * @return PaginatedResult<CounterGoal>
     */
    private function fetchGoals(int $counterId, int $limit, int $page): PaginatedResult
    {
        $response = $this->http->request('GET', $this->withQuery($this->goalsPath($counterId), [
            'page' => $page,
            'limit' => $limit,
        ]));

        return $this->pageWithoutTotal($response, 'goals', $page, $limit, static function (array $row): CounterGoal {
            return CounterGoal::fromArray($row);
        });
    }

    /**
     * Страница списка без total.
     *
     * @param callable(array<string, mixed>): mixed $factory фабрика модели из строки
     * @return PaginatedResult<mixed>
     */
    private function pageWithoutTotal(
        ApiResponse $response,
        string $itemsKey,
        int $page,
        int $limit,
        callable $factory
    ): PaginatedResult {
        $data = $response->getData();
        $rows = isset($data[$itemsKey]) && is_array($data[$itemsKey]) ? $data[$itemsKey] : [];
        $items = array_map(
            static function ($row) use ($factory) {
                return $factory(is_array($row) ? $row : []);
            },
            array_values($rows)
        );

        return PaginatedResult::withoutTotal($items, $page, $limit, $response->getApiPointBalance());
    }

    /**
     * Проверка пагинации до запроса: limit — 1–200, page — от 1.
     *
     * @throws ValidationException
     */
    private function assertPagination(int $limit, int $page): void
    {
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new ValidationException(sprintf(
                'limit должен быть в диапазоне 1–%d, передано %d.',
                self::MAX_LIMIT,
                $limit
            ));
        }
        if ($page < 1) {
            throw new ValidationException(sprintf('page должен быть ≥ 1, передано %d.', $page));
        }
    }

    /**
     * ID созданной сущности из поля `createdID` ответа.
     *
     * @throws InvalidResponseException если в ответе нет целого createdID
     */
    private function createdId(ApiResponse $response, string $method, string $path): int
    {
        $data = $response->getData();
        $id = $data['createdID'] ?? null;
        if (is_string($id) && preg_match('/^\d+$/', $id) === 1) {
            $id = (int) $id;
        }
        if (!is_int($id)) {
            throw new InvalidResponseException(
                sprintf('В ответе %s %s нет ID созданной записи (createdID).', $method, $path),
                $response->getStatusCode(),
                null,
                null,
                $response->getRaw()
            );
        }

        return $id;
    }

    private function countersPath(): string
    {
        return $this->accountPath('pixel/counters');
    }

    private function counterPath(int $counterId): string
    {
        return $this->accountPath('pixel/counters/' . $counterId);
    }

    private function goalsPath(int $counterId): string
    {
        return $this->counterPath($counterId) . '/goals';
    }

    private function goalPath(int $counterId, int $goalId): string
    {
        return $this->goalsPath($counterId) . '/' . $goalId;
    }
}
