<?php

declare(strict_types=1);

namespace AvitoAds\Enum;

/**
 * Известные типы цели посадочной страницы (`Landing::getTargetType()`).
 *
 * В swagger значения перечислены в описании поля, а не в enum: API может вернуть
 * и другие. Неизвестное значение возвращается строкой как есть.
 */
final class LandingTargetType extends AbstractEnum
{
    public const EXTERNAL = 'external';
    public const ITEM = 'item';
    public const USER_PROFILE = 'user_profile';
    public const BRANDS_PROFILE = 'brands_profile';
    public const BRANDSPACE = 'brandspace';
}
