<?php

declare(strict_types=1);

namespace AvitoAds\Model;

use AvitoAds\Enum\CounterGoalOccurrenceType;

/**
 * Условие срабатывания цели счётчика.
 *
 * В ответе — `CounterGoal::getOccurrenceCondition()`. Для создания цели
 * (`CounterResource::createGoal()`) условие собирается конструкторами по трём вариантам:
 *
 *     CounterGoalCondition::pageView('https://example.com/thanks*'); // просмотр страницы
 *     CounterGoalCondition::jsEvent('form_sent');                   // JS-событие
 *     CounterGoalCondition::visit();                                // визит
 *
 * SDK отправляет канонические значения `occurrenceType` (`pageView`, `jsGoal`, `visit`)
 * и только поле нужного варианта. Длину маски URL и имени события проверяет API.
 */
final class CounterGoalCondition extends AbstractModel
{
    /**
     * Просмотр страницы.
     *
     * @param string $watchPageUrl маска URL, от 1 до 3000 символов
     */
    public static function pageView(string $watchPageUrl): self
    {
        return new self([
            'occurrenceType' => CounterGoalOccurrenceType::PAGE_VIEW,
            'watchPageUrl' => $watchPageUrl,
        ]);
    }

    /**
     * JS-событие.
     *
     * @param string $goalName имя JS-события, от 1 до 100 символов
     */
    public static function jsEvent(string $goalName): self
    {
        return new self([
            'occurrenceType' => CounterGoalOccurrenceType::JS_GOAL,
            'goalName' => $goalName,
        ]);
    }

    /**
     * Визит. Цель «Визит» API создаёт вместе со счётчиком.
     */
    public static function visit(): self
    {
        return new self(['occurrenceType' => CounterGoalOccurrenceType::VISIT]);
    }

    /**
     * Тип события: известные значения — \AvitoAds\Enum\CounterGoalOccurrenceType
     * (`pageView`, `jsGoal`, `visit`, `ecom`).
     *
     * В ответе API это строка без перечня значений: неизвестное значение возвращается как есть.
     */
    public function getOccurrenceType(): ?string
    {
        return $this->getString('occurrenceType');
    }

    /** Маска URL для просмотра страницы; null — не задана. */
    public function getWatchPageUrl(): ?string
    {
        return $this->getString('watchPageUrl');
    }

    /** Имя JS-события; null — не задано. */
    public function getGoalName(): ?string
    {
        return $this->getString('goalName');
    }

    /** Тип события электронной торговли; null — не задан. */
    public function getEcomEventName(): ?string
    {
        return $this->getString('ecomEventName');
    }
}
