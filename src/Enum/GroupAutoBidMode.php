<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Режим автоставки группы (`GroupBidding::getAutoBidMode()`).
 *
 * Значения в ответах API не проверяются: неизвестное значение возвращается строкой как есть.
 */
final class GroupAutoBidMode extends AbstractEnum
{
    public const MIN_BID = 'minBid';
    public const MAX_BID = 'maxBid';
}
