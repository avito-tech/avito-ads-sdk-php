<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Сохранённые цели кампании (`Campaign::getGoals()`).
 */
final class CampaignGoals extends AbstractModel
{
    /**
     * Цели click-in — типы действий на Авито, строками как есть; [] — нет.
     *
     * @return string[]
     */
    public function getClickIn(): array
    {
        return $this->getStringList('clickIn');
    }

    /**
     * Цели click-out — ID целей счётчика; [] — нет.
     *
     * @return int[]
     */
    public function getClickOut(): array
    {
        return $this->getIntList('clickOut');
    }
}
