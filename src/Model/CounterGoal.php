<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Цель счётчика (`CounterResource::listGoals()`, `iterateGoals()`).
 */
final class CounterGoal extends AbstractModel
{
    public function getId(): ?int
    {
        return $this->getInt('id');
    }

    /** ID счётчика, к которому относится цель. */
    public function getCounterId(): ?int
    {
        return $this->getInt('counterID');
    }

    public function getName(): ?string
    {
        return $this->getString('name');
    }

    /**
     * Тип цели: см. \AvitoAds\Enum\CounterGoalTargetType; `unknown` — тип не определён.
     *
     * Неизвестное значение возвращается строкой как есть.
     */
    public function getTargetType(): ?string
    {
        return $this->getString('targetType');
    }

    /**
     * Статус цели: известные значения — \AvitoAds\Enum\CounterGoalStatus (`active`, `no_data`, `unknown`).
     *
     * В API это строка без перечня значений: неизвестное значение возвращается как есть.
     */
    public function getStatus(): ?string
    {
        return $this->getString('status');
    }

    /** Дата и время последнего события строкой RFC 3339; null — событий не было. */
    public function getLastEventAt(): ?string
    {
        return $this->getString('lastEventAt');
    }

    /** Условие срабатывания; null — API не вернул условие. */
    public function getOccurrenceCondition(): ?CounterGoalCondition
    {
        return $this->getModel('occurrenceCondition', CounterGoalCondition::class);
    }
}
