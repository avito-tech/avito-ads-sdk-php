<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Известные статусы цели счётчика (`CounterGoal::getStatus()`).
 *
 * В ответе API это строка без перечня значений: неизвестный статус возвращается как есть.
 */
final class CounterGoalStatus extends AbstractEnum
{
    /** События приходят. */
    public const ACTIVE = 'active';

    /** Нет данных о событиях цели. */
    public const NO_DATA = 'no_data';

    /** Статус не определён. */
    public const UNKNOWN = 'unknown';
}
