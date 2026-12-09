<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Управление ставкой группы (`Group::getBidding()`).
 */
final class GroupBidding extends AbstractModel
{
    /**
     * Режим ставки: см. \AvitoAds\Enum\GroupBiddingMode (`manual`, `autoBid`).
     *
     * Неизвестное значение возвращается строкой как есть.
     */
    public function getMode(): ?string
    {
        return $this->getString('mode');
    }

    /**
     * Режим автоставки: см. \AvitoAds\Enum\GroupAutoBidMode (`minBid`, `maxBid`); null — не автоставка.
     *
     * Неизвестное значение возвращается строкой как есть.
     */
    public function getAutoBidMode(): ?string
    {
        return $this->getString('autoBidMode');
    }

    /**
     * Сохранённая ставка или верхняя граница автоставки в рублях с НДС, с копейками (дробное число).
     *
     * null — значения нет (например, для `minBid`). Не приводите null к 0: это разные состояния.
     */
    public function getPrice(): ?float
    {
        return $this->getFloat('price');
    }
}
