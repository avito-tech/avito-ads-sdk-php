<?php

declare(strict_types=1);

namespace AvitoAds\Tests\Unit;

use AvitoAds\Enum\ContractCounterpartyType;
use AvitoAds\Exception\ValidationException;
use AvitoAds\Resource\ContractBuilder;
use PHPUnit\Framework\TestCase;

final class ContractBuilderTest extends TestCase
{
    public function testValidServiceContract(): void
    {
        $body = ContractBuilder::service()
            ->advertiser(987)
            ->counterpartyType(ContractCounterpartyType::DIRECT_WITH_ADVERTISER)
            ->subject('distribution')
            ->reportingRequired(true)
            ->date('2025-01-01')
            ->number('A-1')
            ->intermediary(['inn' => '7712345678'])
            ->build();

        self::assertSame('service', $body['type']);
        self::assertSame('direct_with_advertiser', $body['description']);
        self::assertSame('A-1', $body['number']);
        self::assertArrayHasKey('intermediary', $body);
    }

    public function testValidExternalContract(): void
    {
        $body = ContractBuilder::external('EXT-1')
            ->advertiser(1)
            ->counterpartyType('advertiser_intermediary')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertSame('external', $body['type']);
        self::assertSame('EXT-1', $body['cid']);
    }

    public function testAdditionalAgreementWithParentId(): void
    {
        $body = ContractBuilder::intermediaryContract()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('mediation')
            ->object('commercial')
            ->reportingRequired(true)
            ->fundsAllocationToPrincipal(true)
            ->date('2025-03-01')
            ->number('DS-1')
            ->parentId(100)
            ->build();

        self::assertSame(100, $body['parentId']);
        self::assertArrayNotHasKey('intermediary', $body);
    }

    public function testServiceMissingDateThrows(): void
    {
        $this->expectException(ValidationException::class);
        ContractBuilder::service()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('distribution')
            ->reportingRequired(true)
            ->number('A-1')
            ->intermediary(['inn' => '1'])
            ->build();
    }

    public function testExternalWithParentIdThrows(): void
    {
        $this->expectException(ValidationException::class);
        ContractBuilder::external('EXT-1')
            ->advertiser(1)
            ->counterpartyType('advertiser_intermediary')
            ->parentId(5)
            ->build();
    }

    public function testIntermediaryMissingObjectThrows(): void
    {
        $this->expectException(ValidationException::class);
        ContractBuilder::intermediaryContract()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('mediation')
            ->reportingRequired(true)
            ->date('2025-01-01')
            ->number('N-1')
            ->intermediary(['inn' => '1'])
            ->build();
    }

    public function testParentIdWithIntermediaryThrows(): void
    {
        $this->expectException(ValidationException::class);
        ContractBuilder::intermediaryContract()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('mediation')
            ->object('commercial')
            ->reportingRequired(true)
            ->fundsAllocationToPrincipal(false)
            ->date('2025-01-01')
            ->number('N-1')
            ->parentId(7)
            ->intermediary(['inn' => '1'])
            ->build();
    }

    public function testMissingIntermediaryWithoutParentThrows(): void
    {
        $this->expectException(ValidationException::class);
        ContractBuilder::service()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('distribution')
            ->reportingRequired(true)
            ->date('2025-01-01')
            ->number('A-1')
            ->build();
    }

    /**
     * @return array<string, array{0: ContractBuilder}>
     */
    public function contractsWithoutFlags(): array
    {
        return [
            'service' => [ContractBuilder::service()->subject('distribution')],
            'intermediary' => [ContractBuilder::intermediaryContract()->subject('mediation')->object('commercial')],
        ];
    }

    /**
     * @dataProvider contractsWithoutFlags
     */
    public function testFlagsAreOptionalAndNotSentWhenUnset(ContractBuilder $builder): void
    {
        $body = $builder
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->date('2025-01-01')
            ->number('A-1')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertArrayNotHasKey('isReportingRequired', $body);
        self::assertArrayNotHasKey('isFundsAllocationToPrincipal', $body);
    }

    /**
     * @return array<string, array{0: ContractBuilder}>
     */
    public function contractsWithoutNumber(): array
    {
        return [
            'service' => [ContractBuilder::service()->subject('distribution')],
            'intermediary' => [ContractBuilder::intermediaryContract()->subject('mediation')->object('commercial')],
        ];
    }

    /**
     * Номер договора с swagger 1.6.1 необязателен для service и intermediary.
     *
     * @dataProvider contractsWithoutNumber
     */
    public function testNumberIsOptionalForServiceAndIntermediary(ContractBuilder $builder): void
    {
        $body = $builder
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->date('2025-01-01')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertArrayNotHasKey('number', $body);
        self::assertSame('2025-01-01', $body['date']);
    }

    /**
     * @return array<string, array{0: ContractBuilder, 1: string}>
     */
    public function requiredByType(): array
    {
        $service = static function (): ContractBuilder {
            return ContractBuilder::service()
                ->advertiser(1)
                ->counterpartyType('direct_with_advertiser')
                ->intermediary(['inn' => '1']);
        };
        $intermediary = static function (): ContractBuilder {
            return ContractBuilder::intermediaryContract()
                ->advertiser(1)
                ->counterpartyType('direct_with_advertiser')
                ->intermediary(['inn' => '1']);
        };

        return [
            'service без subject' => [
                $service()->date('2025-01-01'),
                'Для договора типа service обязателен subject.',
            ],
            'service без date' => [
                $service()->subject('distribution'),
                'Для договора типа service обязательна date.',
            ],
            'intermediary без subject' => [
                $intermediary()->object('commercial')->date('2025-01-01'),
                'Для договора типа intermediary обязателен subject.',
            ],
            'intermediary без object' => [
                $intermediary()->subject('mediation')->date('2025-01-01'),
                'Для договора типа intermediary обязателен object.',
            ],
            'intermediary без date' => [
                $intermediary()->subject('mediation')->object('commercial'),
                'Для договора типа intermediary обязательна date.',
            ],
        ];
    }

    /**
     * @dataProvider requiredByType
     */
    public function testRequiredFieldsByType(ContractBuilder $builder, string $message): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($message);
        $builder->build();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public function contractsWithCid(): array
    {
        return ['service' => ['service'], 'intermediary' => ['intermediary']];
    }

    /**
     * @dataProvider contractsWithCid
     */
    public function testCidIsForbiddenForServiceAndIntermediary(string $type): void
    {
        $builder = ContractBuilder::create()
            ->type($type)
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject($type === 'service' ? 'distribution' : 'mediation')
            ->object('commercial')
            ->date('2025-01-01')
            ->cid('EXT-1')
            ->intermediary(['inn' => '1']);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(sprintf('Для договора типа %s нельзя передавать cid.', $type));
        $builder->build();
    }

    public function testExternalRequiresCid(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Для договора типа external обязателен cid.');
        ContractBuilder::create()
            ->type('external')
            ->advertiser(1)
            ->counterpartyType('advertiser_intermediary')
            ->intermediary(['inn' => '1'])
            ->build();
    }

    public function testExternalAcceptsDate(): void
    {
        $body = ContractBuilder::external('EXT-1')
            ->advertiser(1)
            ->counterpartyType('advertiser_intermediary')
            ->date('2025-01-01')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertSame('2025-01-01', $body['date']);
        self::assertArrayNotHasKey('number', $body);
    }

    /**
     * @return array<string, array{0: callable(ContractBuilder): void, 1: string}>
     */
    public function forbiddenForExternal(): array
    {
        return [
            'parentId' => [static function (ContractBuilder $b): void {
                $b->parentId(5);
            }, 'parentId'],
            'number' => [static function (ContractBuilder $b): void {
                $b->number('A-1');
            }, 'number'],
            'subject' => [static function (ContractBuilder $b): void {
                $b->subject('distribution');
            }, 'subject'],
            'object' => [static function (ContractBuilder $b): void {
                $b->object('commercial');
            }, 'object'],
            'number и subject' => [static function (ContractBuilder $b): void {
                $b->subject('distribution')->number('A-1');
            }, 'number, subject'],
        ];
    }

    /**
     * @dataProvider forbiddenForExternal
     * @param callable(ContractBuilder): void $set
     */
    public function testFieldsForbiddenForExternal(callable $set, string $fields): void
    {
        $builder = ContractBuilder::external('EXT-1')
            ->advertiser(1)
            ->counterpartyType('advertiser_intermediary')
            ->intermediary(['inn' => '1']);
        $set($builder);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(sprintf('Для договора типа external нельзя передавать %s.', $fields));
        $builder->build();
    }

    public function testExplicitFlagsAreSentAsIs(): void
    {
        $body = ContractBuilder::intermediaryContract()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('mediation')
            ->object('commercial')
            ->reportingRequired(false)
            ->fundsAllocationToPrincipal(true)
            ->date('2025-01-01')
            ->number('A-1')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertFalse($body['isReportingRequired']);
        self::assertTrue($body['isFundsAllocationToPrincipal']);

        $service = ContractBuilder::service()
            ->advertiser(1)
            ->counterpartyType('direct_with_advertiser')
            ->subject('distribution')
            ->reportingRequired(true)
            ->date('2025-01-01')
            ->number('A-1')
            ->intermediary(['inn' => '1'])
            ->build();

        self::assertTrue($service['isReportingRequired']);
        self::assertArrayNotHasKey('isFundsAllocationToPrincipal', $service);
    }
}
