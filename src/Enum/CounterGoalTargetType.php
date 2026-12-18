<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Тип цели счётчика: при создании и изменении цели (`CounterResource::createGoal()`,
 * `updateGoal()`) и в ответе (`CounterGoal::getTargetType()`).
 *
 * SDK значение не проверяет: в запрос можно передать и тип, которого ещё нет в этом
 * списке. В ответе API может вернуть `unknown` (тип не определён) или другое новое
 * значение — оно возвращается строкой как есть.
 */
final class CounterGoalTargetType extends AbstractEnum
{
    /** Покупка. */
    public const PURCHASE = 'purchase';

    /** Подписка. */
    public const SUBSCRIPTION = 'subscription';

    /** Заполнение заявки. */
    public const APPLICATION_FILLING_OUT = 'application_filling_out';

    /** Контакт. */
    public const CONTACT = 'contact';

    /** Регистрация. */
    public const REGISTRATION = 'registration';

    /** Визит. */
    public const VISIT = 'visit';

    /** Электронная торговля. */
    public const ECOM = 'ecom';
}
