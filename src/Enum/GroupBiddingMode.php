<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Режим ставки группы (`GroupBidding::getMode()`).
 *
 * Значения в ответах API не проверяются: неизвестное значение возвращается строкой как есть.
 */
final class GroupBiddingMode extends AbstractEnum
{
    public const MANUAL = 'manual';
    public const AUTO_BID = 'autoBid';
}
