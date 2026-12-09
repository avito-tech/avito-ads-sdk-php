<?php

declare(strict_types=1);

namespace AvitoAds\Tests\Unit;

use AvitoAds\Enum\CampaignStrategy;
use AvitoAds\Enum\GroupAutoBidMode;
use AvitoAds\Enum\GroupBiddingMode;
use AvitoAds\Enum\GroupFormat;
use AvitoAds\Enum\LandingTargetType;
use AvitoAds\Exception\ValidationException;
use AvitoAds\Model\Campaign;
use AvitoAds\Model\CampaignTreeNode;
use AvitoAds\Model\Creative;
use AvitoAds\Model\EntityTree;
use AvitoAds\Model\Group;
use AvitoAds\Model\Landing;
use AvitoAds\Tests\TestCase;

/**
 * Изменения swagger 1.6.0–1.7.1: стратегия, цели и посадочная кампании, ставка группы,
 * посадочная и значения ККТУ креатива, дерево кампаний, isSelfAdvertisingEnabled.
 */
final class Swagger171Test extends TestCase
{
    private const LANDING = [
        'id' => 10,
        'accountId' => 123456789,
        'link' => 'https://example.com/?utm=1',
        'status' => 'active',
        'targetType' => 'external',
        'counterId' => 77,
        'resolvedUrl' => 'https://example.com/',
        'inheritsParentLanding' => true,
    ];

    public function testCampaignStrategyGoalsAndLanding(): void
    {
        $campaign = Campaign::fromArray([
            'id' => 1,
            'campaignStrategy' => 'maxConversion',
            'goals' => ['clickIn' => ['contacts', 'new_action'], 'clickOut' => [101, 102]],
            'landing' => self::LANDING,
        ]);

        self::assertSame(CampaignStrategy::MAX_CONVERSION, $campaign->getCampaignStrategy());
        $goals = $campaign->getGoals();
        self::assertNotNull($goals);
        self::assertSame(['contacts', 'new_action'], $goals->getClickIn());
        self::assertSame([101, 102], $goals->getClickOut());

        $landing = $campaign->getLanding();
        self::assertInstanceOf(Landing::class, $landing);
        self::assertSame(10, $landing->getId());
        self::assertSame(123456789, $landing->getAccountId());
        self::assertSame('https://example.com/?utm=1', $landing->getLink());
        self::assertSame('active', $landing->getStatus());
        self::assertSame(LandingTargetType::EXTERNAL, $landing->getTargetType());
        self::assertSame(77, $landing->getCounterId());
        self::assertSame('https://example.com/', $landing->getResolvedUrl());
        self::assertTrue($landing->getInheritsParentLanding());
    }

    public function testCampaignWithoutNewFieldsAndUnknownStrategy(): void
    {
        $campaign = Campaign::fromArray(['id' => 1, 'goals' => null, 'landing' => null]);
        self::assertNull($campaign->getCampaignStrategy());
        self::assertNull($campaign->getGoals());
        self::assertNull($campaign->getLanding());

        $unknown = Campaign::fromArray(['campaignStrategy' => 'maxSomething']);
        self::assertSame('maxSomething', $unknown->getCampaignStrategy());
        self::assertFalse(CampaignStrategy::isValid('maxSomething'));

        $goals = Campaign::fromArray(['goals' => ['clickIn' => ['contacts']]])->getGoals();
        self::assertNotNull($goals);
        self::assertSame([], $goals->getClickOut());
    }

    public function testLandingMinimalAndUnknownTargetType(): void
    {
        $landing = Landing::fromArray([
            'id' => 1, 'accountId' => 2, 'link' => 'https://www.avito.ru/item', 'status' => 'active',
            'targetType' => 'new_type',
        ]);
        self::assertSame('new_type', $landing->getTargetType());
        self::assertFalse($landing->getInheritsParentLanding());
        self::assertNull($landing->getCounterId());
        self::assertNull($landing->getResolvedUrl());
    }

    public function testGroupBidding(): void
    {
        $manual = Group::fromArray(['bidding' => ['mode' => 'manual', 'price' => 12.5]])->getBidding();
        self::assertNotNull($manual);
        self::assertSame(GroupBiddingMode::MANUAL, $manual->getMode());
        self::assertNull($manual->getAutoBidMode());
        self::assertSame(12.5, $manual->getPrice());

        $maxBid = Group::fromArray(['bidding' => ['mode' => 'autoBid', 'autoBidMode' => 'maxBid', 'price' => 30]])
            ->getBidding();
        self::assertNotNull($maxBid);
        self::assertSame(GroupBiddingMode::AUTO_BID, $maxBid->getMode());
        self::assertSame(GroupAutoBidMode::MAX_BID, $maxBid->getAutoBidMode());
        self::assertSame(30.0, $maxBid->getPrice());

        $minBid = Group::fromArray(['bidding' => ['mode' => 'autoBid', 'autoBidMode' => 'minBid']])->getBidding();
        self::assertNotNull($minBid);
        self::assertSame(GroupAutoBidMode::MIN_BID, $minBid->getAutoBidMode());
        self::assertNull($minBid->getPrice());

        $zero = Group::fromArray(['bidding' => ['mode' => 'manual', 'price' => 0]])->getBidding();
        self::assertNotNull($zero);
        self::assertSame(0.0, $zero->getPrice());

        self::assertNull(Group::fromArray([])->getBidding());
        self::assertNull(Group::fromArray(['bidding' => null])->getBidding());
        $unknown = Group::fromArray(['bidding' => ['mode' => 'smart']])->getBidding();
        self::assertNotNull($unknown);
        self::assertSame('smart', $unknown->getMode());
    }

    public function testGroupFormatMediaNative(): void
    {
        self::assertTrue(GroupFormat::isValid('mediaNative'));
        self::assertSame(GroupFormat::MEDIA_NATIVE, Group::fromArray(['format' => 'mediaNative'])->getFormat());
    }

    public function testCreativeLandingKktuFieldValuesAndDeprecatedOriginUrl(): void
    {
        $creative = Creative::fromArray([
            'link' => 'https://example.com/new',
            'originUrl' => 'https://example.com/old',
            'landing' => self::LANDING,
            'kktuFieldValues' => ['field1' => 'значение', 'field2' => '', 'docs' => 'a.pdf,b.pdf'],
            'kktuFields' => [['key' => 'field1', 'value' => 'значение']],
        ]);

        self::assertSame('https://example.com/new', $creative->getLink());
        self::assertSame('https://example.com/old', $creative->getOriginUrl());
        $landing = $creative->getLanding();
        self::assertNotNull($landing);
        self::assertSame('https://example.com/?utm=1', $landing->getLink());
        self::assertSame(
            ['field1' => 'значение', 'field2' => '', 'docs' => 'a.pdf,b.pdf'],
            $creative->getKktuFieldValues()
        );
        self::assertCount(1, $creative->getKktuFields());

        $empty = Creative::fromArray(['kktuFieldValues' => null]);
        self::assertSame([], $empty->getKktuFieldValues());
        self::assertNull($empty->getLanding());
        self::assertSame([], Creative::fromArray([])->getKktuFieldValues());
    }

    public function testEntityTreeWithoutIdsSendsNoParameter(): void
    {
        $client = $this->makeClient([
            $this->tokenResponse(),
            $this->jsonResponse(200, ['campaigns' => [
                [
                    'id' => 75,
                    'name' => 'Кампания',
                    'groups' => [
                        ['id' => 7, 'name' => 'Группа', 'creatives' => [['id' => 3, 'name' => 'Креатив']]],
                        ['id' => 8, 'name' => 'Пустая группа'],
                    ],
                ],
                ['id' => 76, 'name' => 'Без групп'],
            ]]),
        ]);

        $tree = $client->account()->getEntityTree();
        self::assertInstanceOf(EntityTree::class, $tree);
        $campaigns = $tree->getCampaigns();
        self::assertCount(2, $campaigns);
        self::assertInstanceOf(CampaignTreeNode::class, $campaigns[0]);
        self::assertSame(75, $campaigns[0]->getId());
        self::assertSame('Кампания', $campaigns[0]->getName());
        $groups = $campaigns[0]->getGroups();
        self::assertCount(2, $groups);
        self::assertSame(7, $groups[0]->getId());
        self::assertSame('Группа', $groups[0]->getName());
        self::assertSame(3, $groups[0]->getCreatives()[0]->getId());
        self::assertSame('Креатив', $groups[0]->getCreatives()[0]->getName());
        self::assertSame([], $groups[1]->getCreatives());
        self::assertSame([], $campaigns[1]->getGroups());

        $request = $this->mockHandler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('GET', $request->getMethod());
        self::assertStringEndsWith('/ads/v1/account/123456789/entity-tree', $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame('', (string) $request->getBody());
    }

    public function testEntityTreeEmptyListIsSameAsNoIds(): void
    {
        $client = $this->makeClient([$this->tokenResponse(), $this->jsonResponse(200, ['campaigns' => []])]);

        self::assertSame([], $client->account()->getEntityTree([])->getCampaigns());
        $request = $this->mockHandler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('', $request->getUri()->getQuery());
    }

    public function testEntityTreeWithIdsRepeatsParameter(): void
    {
        $client = $this->makeClient([$this->tokenResponse(), $this->jsonResponse(200, ['campaigns' => []])]);

        $client->account()->getEntityTree([75, '76', 75, 0]);
        $request = $this->mockHandler->getLastRequest();
        self::assertNotNull($request);
        self::assertStringEndsWith('/ads/v1/account/123456789/entity-tree', $request->getUri()->getPath());
        self::assertSame(
            'campaignIDs=75&campaignIDs=76&campaignIDs=75&campaignIDs=0',
            $request->getUri()->getQuery()
        );
    }

    public function testEntityTreeRejectsNonIntegerIdBeforeRequest(): void
    {
        $client = $this->makeClient([$this->tokenResponse()]);

        $this->expectException(ValidationException::class);
        try {
            $client->account()->getEntityTree([75, '7,5']);
        } finally {
            // Ни токен, ни сам метод не запрашивались.
            self::assertCount(1, $this->mockHandler);
        }
    }

    public function testCreateNonpayerChildDefaultsSelfAdvertisingToTrue(): void
    {
        $client = $this->makeClient([
            $this->tokenResponse(),
            $this->jsonResponse(200, ['accountID' => 1, 'clientKey' => 'k', 'clientSecret' => 's']),
            $this->jsonResponse(200, ['accountID' => 2, 'clientKey' => 'k', 'clientSecret' => 's']),
        ]);

        $client->childAccounts()->createNonpayerChild('ООО Дочка');
        $request = $this->mockHandler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame(
            ['shortName' => 'ООО Дочка', 'isSelfAdvertisingEnabled' => true],
            json_decode((string) $request->getBody(), true)
        );

        $client->childAccounts()->createNonpayerChild('ООО Дочка 2', false);
        $request = $this->mockHandler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame(
            ['shortName' => 'ООО Дочка 2', 'isSelfAdvertisingEnabled' => false],
            json_decode((string) $request->getBody(), true)
        );
    }
}
