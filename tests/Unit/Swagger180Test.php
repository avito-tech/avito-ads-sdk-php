<?php

declare(strict_types=1);

namespace AvitoAds\Tests\Unit;

use AvitoAds\Client;
use AvitoAds\Configuration;
use AvitoAds\Enum\CounterGoalOccurrenceType;
use AvitoAds\Enum\CounterGoalStatus;
use AvitoAds\Enum\CounterGoalTargetType;
use AvitoAds\Enum\CounterStatus;
use AvitoAds\Exception\InvalidResponseException;
use AvitoAds\Exception\ValidationException;
use AvitoAds\Model\Counter;
use AvitoAds\Model\CounterGoal;
use AvitoAds\Model\CounterGoalCondition;
use AvitoAds\Model\Pagination\PaginatedResult;
use AvitoAds\Resource\CounterResource;
use AvitoAds\Tests\TestCase;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Изменения swagger 1.8.0: счётчики и цели счётчика (`$client->counters()`).
 */
final class Swagger180Test extends TestCase
{
    private const COUNTERS_PATH = '/ads/v1/account/123456789/pixel/counters';

    private const COUNTER = [
        'id' => 3771894,
        'accountID' => 123456789,
        'name' => 'Мой сайт',
        'mainDomain' => 'https://example.com',
        'domains' => ['example.com', 'shop.example.com'],
        'status' => 'active',
        'createdAt' => '2026-10-02T11:21:04.16+03:00',
        'lastEventAt' => '2026-12-17T09:00:00+03:00',
        'favicon' => 'data:image/vnd.microsoft.icon;base64,AAAB',
        'ecomEnabled' => true,
        'dataLayerName' => 'myLayer',
    ];

    /** Счётчик без событий, как на prod: необязательные поля — null. */
    private const COUNTER_NULLS = [
        'id' => 1,
        'accountID' => 123456789,
        'name' => 'Без событий',
        'mainDomain' => 'https://example.org',
        'domains' => ['example.org'],
        'status' => 'no_data',
        'createdAt' => '2026-10-02T11:21:04.16+03:00',
        'lastEventAt' => null,
        'favicon' => null,
        'ecomEnabled' => null,
        'dataLayerName' => null,
    ];

    /** @var array<int, array{request: RequestInterface}> Все отправленные запросы (включая токен). */
    private $history = [];

    // ---------------------------------------------------------------- клиент и enum

    public function testClientExposesCountersResource(): void
    {
        $client = new Client(Configuration::create('id', 'secret', 1)->withHttpHandler(new MockHandler([])));

        self::assertInstanceOf(CounterResource::class, $client->counters());
        self::assertSame($client->counters(), $client->counters());
    }

    public function testEnums(): void
    {
        self::assertSame(['unknown', 'active', 'no_data'], CounterStatus::all());
        self::assertSame(['active', 'no_data', 'unknown'], CounterGoalStatus::all());
        self::assertSame(['pageView', 'jsGoal', 'visit', 'ecom'], CounterGoalOccurrenceType::all());
        self::assertSame([
            'purchase', 'subscription', 'application_filling_out', 'contact', 'registration', 'visit', 'ecom',
        ], CounterGoalTargetType::all());
    }

    // ---------------------------------------------------------------- список счётчиков

    public function testListCountersDefaults(): void
    {
        $client = $this->client([
            $this->jsonResponse(
                200,
                ['counters' => [self::COUNTER, self::COUNTER_NULLS]],
                ['Api-Point-Balance' => '995']
            ),
        ]);

        $result = $client->counters()->list();

        $request = $this->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH, $request->getUri()->getPath());
        self::assertSame('page=1&limit=100', $request->getUri()->getQuery());
        self::assertSame('', (string) $request->getBody());

        self::assertInstanceOf(PaginatedResult::class, $result);
        self::assertCount(2, $result);
        self::assertSame(1, $result->getPage());
        self::assertSame(100, $result->getLimit());
        self::assertSame(995, $result->getApiPointBalance());
        // API не возвращает total: SDK его не выдумывает.
        self::assertFalse($result->hasTotal());
        self::assertSame(0, $result->getTotal());
        self::assertFalse($result->hasNextPage());

        $counter = $result->getItems()[0];
        self::assertInstanceOf(Counter::class, $counter);
        self::assertSame(3771894, $counter->getId());
        self::assertSame(123456789, $counter->getAccountId());
        self::assertSame('Мой сайт', $counter->getName());
        self::assertSame('https://example.com', $counter->getMainDomain());
        self::assertSame(['example.com', 'shop.example.com'], $counter->getDomains());
        self::assertSame(CounterStatus::ACTIVE, $counter->getStatus());
        self::assertSame('2026-10-02T11:21:04.16+03:00', $counter->getCreatedAt());
        self::assertSame('2026-12-17T09:00:00+03:00', $counter->getLastEventAt());
        self::assertSame('data:image/vnd.microsoft.icon;base64,AAAB', $counter->getFavicon());
        self::assertTrue($counter->isEcomEnabled());
        self::assertSame('myLayer', $counter->getDataLayerName());
    }

    public function testListCountersWithFaviconPageAndLimit(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['counters' => [self::COUNTER]])]);

        $result = $client->counters()->list(200, 3, true);

        self::assertSame('page=3&limit=200&withFavicon=true', $this->lastRequest()->getUri()->getQuery());
        self::assertSame(3, $result->getPage());
        self::assertSame(200, $result->getLimit());
    }

    public function testFullPageHasNextPage(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['counters' => [self::COUNTER, self::COUNTER_NULLS]])]);

        $result = $client->counters()->list(2);

        self::assertTrue($result->hasNextPage());
        self::assertSame(0, $result->getTotal());
    }

    public function testCounterNullFieldsAreNotFalseOrEmpty(): void
    {
        $counter = Counter::fromArray(self::COUNTER_NULLS);

        self::assertNull($counter->getLastEventAt());
        self::assertNull($counter->getFavicon());
        self::assertNull($counter->isEcomEnabled());
        self::assertNull($counter->getDataLayerName());
        self::assertSame(CounterStatus::NO_DATA, $counter->getStatus());

        $off = Counter::fromArray(['ecomEnabled' => false, 'dataLayerName' => '', 'domains' => []]);
        self::assertFalse($off->isEcomEnabled());
        self::assertSame('', $off->getDataLayerName());
        self::assertSame([], $off->getDomains());

        $empty = Counter::fromArray([]);
        self::assertNull($empty->getId());
        self::assertNull($empty->getStatus());
        self::assertSame([], $empty->getDomains());
    }

    public function testUnknownCounterStatusIsReturnedAsIs(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['counters' => [['id' => 5, 'status' => 'paused_new']]])]);

        $counter = $client->counters()->list()->getItems()[0];
        self::assertSame('paused_new', $counter->getStatus());
        self::assertFalse(CounterStatus::isValid('paused_new'));
    }

    /**
     * @return array<string, array{0: int, 1: int}>
     */
    public function invalidPagination(): array
    {
        return [
            'limit 0' => [0, 1],
            'limit 201' => [201, 1],
            'page 0' => [100, 0],
        ];
    }

    /**
     * @dataProvider invalidPagination
     */
    public function testListCountersValidatesPaginationBeforeRequest(int $limit, int $page): void
    {
        $client = $this->client([]);

        try {
            $client->counters()->list($limit, $page);
            self::fail('Ожидалось ValidationException');
        } catch (ValidationException $e) {
            self::assertSame([], $this->history);
        }
    }

    /**
     * @dataProvider invalidPagination
     */
    public function testListGoalsValidatesPaginationBeforeRequest(int $limit, int $page): void
    {
        $client = $this->client([]);

        try {
            $client->counters()->listGoals(77, $limit, $page);
            self::fail('Ожидалось ValidationException');
        } catch (ValidationException $e) {
            self::assertSame([], $this->history);
        }
    }

    // ---------------------------------------------------------------- обход страниц

    public function testIterateCountersStopsOnIncompletePage(): void
    {
        $client = $this->client([
            $this->jsonResponse(200, ['counters' => [['id' => 1], ['id' => 2]]]),
            $this->jsonResponse(200, ['counters' => [['id' => 3], ['id' => 4]]]),
            $this->jsonResponse(200, ['counters' => [['id' => 5]]]),
            // Не должен запрашиваться.
            $this->jsonResponse(200, ['counters' => [['id' => 6]]]),
        ]);

        $ids = [];
        foreach ($client->counters()->iterate(2) as $counter) {
            self::assertInstanceOf(Counter::class, $counter);
            $ids[] = $counter->getId();
        }

        self::assertSame([1, 2, 3, 4, 5], $ids);
        self::assertSame(
            ['page=1&limit=2', 'page=2&limit=2', 'page=3&limit=2'],
            $this->apiQueries()
        );
    }

    public function testIterateCountersStopsOnEmptyPageAndUsesLimit200ByDefault(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['counters' => []])]);

        self::assertSame([], iterator_to_array($client->counters()->iterate(), false));
        self::assertSame(['page=1&limit=200'], $this->apiQueries());
    }

    public function testIterateCountersPassesFavicon(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['counters' => [self::COUNTER]])]);

        iterator_to_array($client->counters()->iterate(50, true), false);
        self::assertSame(['page=1&limit=50&withFavicon=true'], $this->apiQueries());
    }

    public function testIterateValidatesLimitWhenCalled(): void
    {
        $client = $this->client([]);

        try {
            $client->counters()->iterate(201);
            self::fail('Ожидалось ValidationException');
        } catch (ValidationException $e) {
            self::assertSame([], $this->history);
        }

        $this->expectException(ValidationException::class);
        $client->counters()->iterateGoals(77, 0);
    }

    public function testIterateGoalsStopsOnIncompletePage(): void
    {
        $client = $this->client([
            $this->jsonResponse(200, ['goals' => [['id' => 10], ['id' => 11], ['id' => 12]]]),
            $this->jsonResponse(200, ['goals' => [['id' => 13]]]),
        ]);

        $ids = [];
        foreach ($client->counters()->iterateGoals(77, 3) as $goal) {
            self::assertInstanceOf(CounterGoal::class, $goal);
            $ids[] = $goal->getId();
        }

        self::assertSame([10, 11, 12, 13], $ids);
        self::assertSame(['page=1&limit=3', 'page=2&limit=3'], $this->apiQueries());
        self::assertSame(self::COUNTERS_PATH . '/77/goals', $this->lastRequest()->getUri()->getPath());
    }

    // ---------------------------------------------------------------- создание и изменение счётчика

    public function testCreateCounterWithoutNameDoesNotSendIt(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['createdID' => 42])]);

        $id = $client->counters()->create('https://example.com');

        self::assertSame(42, $id);
        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH, $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame(['mainDomain' => 'https://example.com'], $this->lastBody());
    }

    public function testCreateCounterWithName(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['createdID' => 43])]);

        self::assertSame(43, $client->counters()->create('https://example.com', 'SDK 1.8.0 check'));
        self::assertSame(['mainDomain' => 'https://example.com', 'name' => 'SDK 1.8.0 check'], $this->lastBody());
    }

    public function testCreateWithoutCreatedIdThrowsInvalidResponse(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['id' => 42])]);

        $this->expectException(InvalidResponseException::class);
        $client->counters()->create('https://example.com');
    }

    public function testUpdateCounterSendsOnlySetFieldsAndAccepts204(): void
    {
        $client = $this->client([new Response(204, [], ''), new Response(204, [], '')]);

        $client->counters()->update(77, 'Новое имя');
        $request = $this->lastRequest();
        self::assertSame('PATCH', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH . '/77', $request->getUri()->getPath());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame(['name' => 'Новое имя'], $this->lastBody());

        // false — это значение, а не «не менять».
        $client->counters()->update(77, null, false, 'myLayer');
        self::assertSame(['ecomEnabled' => false, 'dataLayerName' => 'myLayer'], $this->lastBody());
    }

    public function testUpdateCounterWithoutFieldsThrowsBeforeRequest(): void
    {
        $client = $this->client([]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('name, ecomEnabled или dataLayerName');
        try {
            $client->counters()->update(77);
        } finally {
            self::assertSame([], $this->history);
        }
    }

    // ---------------------------------------------------------------- цели

    public function testListGoalsParsesConditionsNullsAndUnknownValues(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['goals' => [
            [
                'id' => 10,
                'counterID' => 77,
                'name' => 'Визит',
                'targetType' => 'visit',
                'status' => 'no_data',
                'lastEventAt' => null,
                'occurrenceCondition' => [
                    'occurrenceType' => 'visit',
                    'watchPageUrl' => null,
                    'goalName' => null,
                    'ecomEventName' => null,
                ],
            ],
            [
                'id' => 11,
                'counterID' => 77,
                'name' => 'Спасибо',
                'targetType' => 'purchase',
                'status' => 'active',
                'lastEventAt' => '2026-12-17T09:00:00+03:00',
                'occurrenceCondition' => [
                    'occurrenceType' => 'pageView',
                    'watchPageUrl' => 'https://example.com/thanks*',
                ],
            ],
            [
                'id' => 12,
                'counterID' => 77,
                'name' => 'Новая',
                'targetType' => 'unknown',
                'status' => 'archived_new',
                'lastEventAt' => null,
                'occurrenceCondition' => null,
            ],
            [
                'id' => 13,
                'targetType' => 'ecom',
                'occurrenceCondition' => ['occurrenceType' => 'ecom_new', 'ecomEventName' => 'purchase'],
            ],
        ]])]);

        $result = $client->counters()->listGoals(77);

        $request = $this->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH . '/77/goals', $request->getUri()->getPath());
        self::assertSame('page=1&limit=100', $request->getUri()->getQuery());
        self::assertFalse($result->hasTotal());
        self::assertSame(0, $result->getTotal());
        self::assertFalse($result->hasNextPage());

        [$visit, $page, $unknown, $ecom] = $result->getItems();

        self::assertInstanceOf(CounterGoal::class, $visit);
        self::assertSame(10, $visit->getId());
        self::assertSame(77, $visit->getCounterId());
        self::assertSame('Визит', $visit->getName());
        self::assertSame(CounterGoalTargetType::VISIT, $visit->getTargetType());
        self::assertSame(CounterGoalStatus::NO_DATA, $visit->getStatus());
        self::assertNull($visit->getLastEventAt());
        $condition = $visit->getOccurrenceCondition();
        self::assertInstanceOf(CounterGoalCondition::class, $condition);
        self::assertSame(CounterGoalOccurrenceType::VISIT, $condition->getOccurrenceType());
        self::assertNull($condition->getWatchPageUrl());
        self::assertNull($condition->getGoalName());
        self::assertNull($condition->getEcomEventName());

        self::assertSame('2026-12-17T09:00:00+03:00', $page->getLastEventAt());
        $condition = $page->getOccurrenceCondition();
        self::assertNotNull($condition);
        self::assertSame(CounterGoalOccurrenceType::PAGE_VIEW, $condition->getOccurrenceType());
        self::assertSame('https://example.com/thanks*', $condition->getWatchPageUrl());
        self::assertNull($condition->getGoalName());

        self::assertSame('unknown', $unknown->getTargetType());
        self::assertSame('archived_new', $unknown->getStatus());
        self::assertNull($unknown->getOccurrenceCondition());

        $condition = $ecom->getOccurrenceCondition();
        self::assertNotNull($condition);
        self::assertSame('ecom_new', $condition->getOccurrenceType());
        self::assertSame('purchase', $condition->getEcomEventName());
        self::assertNull($ecom->getStatus());
        self::assertNull($ecom->getCounterId());
    }

    public function testListGoalsPageAndLimit(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['goals' => []])]);

        $result = $client->counters()->listGoals(77, 200, 2);
        self::assertSame('page=2&limit=200', $this->lastRequest()->getUri()->getQuery());
        self::assertCount(0, $result);
        self::assertFalse($result->hasNextPage());
    }

    public function testConditionConstructorsSendCanonicalValues(): void
    {
        self::assertSame(
            ['occurrenceType' => 'pageView', 'watchPageUrl' => 'https://example.com/thanks*'],
            CounterGoalCondition::pageView('https://example.com/thanks*')->toArray()
        );
        self::assertSame(
            ['occurrenceType' => 'jsGoal', 'goalName' => 'sdk_php'],
            CounterGoalCondition::jsEvent('sdk_php')->toArray()
        );
        self::assertSame(['occurrenceType' => 'visit'], CounterGoalCondition::visit()->toArray());

        $condition = CounterGoalCondition::jsEvent('sdk_php');
        self::assertSame(CounterGoalOccurrenceType::JS_GOAL, $condition->getOccurrenceType());
        self::assertSame('sdk_php', $condition->getGoalName());
        self::assertNull($condition->getWatchPageUrl());
    }

    /**
     * @return array<string, array{0: CounterGoalCondition|array<string, mixed>, 1: array<string, mixed>}>
     */
    public function goalConditions(): array
    {
        return [
            'просмотр страницы' => [
                CounterGoalCondition::pageView('https://example.com/thanks*'),
                ['occurrenceType' => 'pageView', 'watchPageUrl' => 'https://example.com/thanks*'],
            ],
            'JS-событие' => [
                CounterGoalCondition::jsEvent('sdk_php'),
                ['occurrenceType' => 'jsGoal', 'goalName' => 'sdk_php'],
            ],
            'визит' => [CounterGoalCondition::visit(), ['occurrenceType' => 'visit']],
            'массив как есть' => [['goalName' => 'form_sent'], ['goalName' => 'form_sent']],
            'массив со snake_case' => [
                ['occurrenceType' => 'page_view', 'watchPageUrl' => '/a'],
                ['occurrenceType' => 'page_view', 'watchPageUrl' => '/a'],
            ],
        ];
    }

    /**
     * @dataProvider goalConditions
     * @param CounterGoalCondition|array<string, mixed> $condition
     * @param array<string, mixed>                      $expected
     */
    public function testCreateGoal($condition, array $expected): void
    {
        $client = $this->client([$this->jsonResponse(200, ['createdID' => 501])]);

        $id = $client->counters()->createGoal(77, 'Цель SDK', CounterGoalTargetType::PURCHASE, $condition);

        self::assertSame(501, $id);
        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH . '/77/goals', $request->getUri()->getPath());
        self::assertSame(
            ['name' => 'Цель SDK', 'targetType' => 'purchase', 'occurrenceCondition' => $expected],
            $this->lastBody()
        );
    }

    public function testCreateGoalAcceptsUnknownTargetTypeAndSendsEmptyConditionAsObject(): void
    {
        $client = $this->client([$this->jsonResponse(200, ['createdID' => '502'])]);

        self::assertSame(502, $client->counters()->createGoal(77, 'Цель', 'new_type', []));
        self::assertSame('new_type', $this->lastBody()['targetType']);
        self::assertStringContainsString('"occurrenceCondition":{}', (string) $this->lastRequest()->getBody());
    }

    public function testCreateGoalRejectsInvalidConditionBeforeRequest(): void
    {
        $client = $this->client([]);

        $this->expectException(ValidationException::class);
        try {
            $client->counters()->createGoal(77, 'Цель', 'purchase', 'visit');
        } finally {
            self::assertSame([], $this->history);
        }
    }

    public function testUpdateGoalSendsOnlySetFieldsAndAccepts204(): void
    {
        $client = $this->client([new Response(204, [], ''), new Response(204, [], ''), new Response(204, [], '')]);

        $client->counters()->updateGoal(77, 501, 'Новое название');
        $request = $this->lastRequest();
        self::assertSame('PATCH', $request->getMethod());
        self::assertSame(self::COUNTERS_PATH . '/77/goals/501', $request->getUri()->getPath());
        self::assertSame(['name' => 'Новое название'], $this->lastBody());

        $client->counters()->updateGoal(77, 501, null, CounterGoalTargetType::CONTACT);
        self::assertSame(['targetType' => 'contact'], $this->lastBody());

        $client->counters()->updateGoal(77, 501, 'Имя', 'registration');
        self::assertSame(['name' => 'Имя', 'targetType' => 'registration'], $this->lastBody());
    }

    public function testUpdateGoalWithoutFieldsThrowsBeforeRequest(): void
    {
        $client = $this->client([]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('name или targetType');
        try {
            $client->counters()->updateGoal(77, 501);
        } finally {
            self::assertSame([], $this->history);
        }
    }

    // ---------------------------------------------------------------- хелперы

    /**
     * Клиент с токеном в начале очереди; все запросы пишутся в $this->history.
     *
     * @param Response[] $apiResponses
     */
    private function client(array $apiResponses): Client
    {
        $this->history = [];
        $mock = new MockHandler(array_merge([$this->tokenResponse()], $apiResponses));
        $this->mockHandler = $mock;
        $handler = Middleware::history($this->history)($mock);
        $config = Configuration::create('test_client_id', 'test_client_secret', 123456789)
            ->withHttpHandler($handler)
            ->withRetryBaseDelay(0);

        return new Client($config);
    }

    private function lastRequest(): RequestInterface
    {
        self::assertNotEmpty($this->history);
        $last = end($this->history);

        return $last['request'];
    }

    /**
     * @return array<string, mixed>
     */
    private function lastBody(): array
    {
        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        self::assertIsArray($body);

        return $body;
    }

    /**
     * Query-строки запросов к API (без запроса токена).
     *
     * @return string[]
     */
    private function apiQueries(): array
    {
        $queries = [];
        foreach ($this->history as $entry) {
            if (substr($entry['request']->getUri()->getPath(), -6) !== '/token') {
                $queries[] = $entry['request']->getUri()->getQuery();
            }
        }

        return $queries;
    }
}
