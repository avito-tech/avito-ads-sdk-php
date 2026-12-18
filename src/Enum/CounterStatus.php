<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Статус поступления событий счётчика (`Counter::getStatus()`).
 *
 * Значения в ответах API не проверяются: неизвестный статус возвращается строкой как есть.
 */
final class CounterStatus extends AbstractEnum
{
    /** Статус не определён. */
    public const UNKNOWN = 'unknown';

    /** События приходят. */
    public const ACTIVE = 'active';

    /**
     * Событий ещё не было или последнее событие старше семи дней.
     *
     * Проверьте, что код счётчика установлен на сайте; данные могут появиться не сразу.
     */
    public const NO_DATA = 'no_data';
}
