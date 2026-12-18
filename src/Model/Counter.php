<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Счётчик сайта (`CounterResource::list()`, `iterate()`).
 *
 * Даты — строками RFC 3339 как в ответе API (например, `2026-10-02T11:21:04.16+03:00`).
 * null у необязательных полей — «значения нет»: не приводите его к false или пустой строке.
 */
final class Counter extends AbstractModel
{
    public function getId(): ?int
    {
        return $this->getInt('id');
    }

    public function getAccountId(): ?int
    {
        return $this->getInt('accountID');
    }

    public function getName(): ?string
    {
        return $this->getString('name');
    }

    /** Основной домен сайта с протоколом. */
    public function getMainDomain(): ?string
    {
        return $this->getString('mainDomain');
    }

    /**
     * Домены счётчика; [] — нет.
     *
     * @return string[]
     */
    public function getDomains(): array
    {
        return $this->getStringList('domains');
    }

    /**
     * Статус поступления событий: см. \AvitoAds\Enum\CounterStatus
     * (`active` — события приходят; `no_data` — событий не было или последнее старше семи дней;
     * `unknown` — не определён).
     *
     * Неизвестное значение возвращается строкой как есть.
     */
    public function getStatus(): ?string
    {
        return $this->getString('status');
    }

    /** Дата и время создания. */
    public function getCreatedAt(): ?string
    {
        return $this->getString('createdAt');
    }

    /** Дата и время последнего полученного события; null — событий не было. */
    public function getLastEventAt(): ?string
    {
        return $this->getString('lastEventAt');
    }

    /**
     * Иконка сайта в формате data URI.
     *
     * Приходит только при запросе списка с `$withFavicon = true` и если иконка доступна; иначе null.
     */
    public function getFavicon(): ?string
    {
        return $this->getString('favicon');
    }

    /** Сбор событий электронной торговли включён; null — значение не задано (это не false). */
    public function isEcomEnabled(): ?bool
    {
        return $this->getBool('ecomEnabled');
    }

    /** Имя слоя данных (dataLayer); null — используется имя по умолчанию. */
    public function getDataLayerName(): ?string
    {
        return $this->getString('dataLayerName');
    }
}
