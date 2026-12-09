<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Посадочная страница кампании или креатива (`Campaign::getLanding()`, `Creative::getLanding()`).
 */
final class Landing extends AbstractModel
{
    public function getId(): ?int
    {
        return $this->getInt('id');
    }

    public function getAccountId(): ?int
    {
        return $this->getInt('accountId');
    }

    /** Готовая актуальная ссылка для перехода на посадочную страницу. */
    public function getLink(): ?string
    {
        return $this->getString('link');
    }

    /** Статус посадочной страницы, строкой как есть. */
    public function getStatus(): ?string
    {
        return $this->getString('status');
    }

    /**
     * Тип цели посадочной страницы: см. \AvitoAds\Enum\LandingTargetType.
     *
     * Неизвестное значение возвращается строкой как есть.
     */
    public function getTargetType(): ?string
    {
        return $this->getString('targetType');
    }

    /** ID счётчика; null — счётчик не привязан. */
    public function getCounterId(): ?int
    {
        return $this->getInt('counterId');
    }

    public function getResolvedUrl(): ?string
    {
        return $this->getString('resolvedUrl');
    }

    /**
     * Наследует ли креатив посадочную страницу кампании.
     *
     * При false API может не передавать поле — тогда тоже false.
     */
    public function getInheritsParentLanding(): bool
    {
        return (bool) $this->getBool('inheritsParentLanding');
    }
}
