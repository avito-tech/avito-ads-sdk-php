<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Стратегия кампании (`Campaign::getCampaignStrategy()`).
 *
 * Значения в ответах API не проверяются: неизвестное значение возвращается строкой как есть.
 */
final class CampaignStrategy extends AbstractEnum
{
    public const MAX_CLICKS = 'maxClicks';
    public const MAX_CONVERSION = 'maxConversion';
    public const MAX_IMPRESSIONS = 'maxImpressions';
    public const MAX_REACH = 'maxReach';
}
