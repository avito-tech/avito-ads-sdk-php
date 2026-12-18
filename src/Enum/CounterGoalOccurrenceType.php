<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Известные типы события, при котором срабатывает цель счётчика
 * (`CounterGoalCondition::getOccurrenceType()`).
 *
 * В ответе API это строка без перечня значений: неизвестное значение возвращается
 * как есть. При создании цели условие удобнее собирать конструкторами
 * `CounterGoalCondition::pageView()`, `jsEvent()` и `visit()`.
 */
final class CounterGoalOccurrenceType extends AbstractEnum
{
    /** Просмотр страницы (поле `watchPageUrl`). */
    public const PAGE_VIEW = 'pageView';

    /** JS-событие (поле `goalName`). */
    public const JS_GOAL = 'jsGoal';

    /** Визит. */
    public const VISIT = 'visit';

    /** Событие электронной торговли (поле `ecomEventName`); такие цели API создаёт сам. */
    public const ECOM = 'ecom';
}
