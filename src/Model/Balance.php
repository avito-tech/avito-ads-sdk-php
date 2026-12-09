<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Баланс аккаунта. Все значения — целые числа с НДС.
 *
 * getBalance() и getBonusBalance() — целые рубли без копеек; для точной суммы
 * используйте getBalanceKopeks() и getBonusBalanceKopeks().
 */
final class Balance extends AbstractModel
{
    /** Денежные средства, целые рубли без копеек; точная сумма — getBalanceKopeks(). */
    public function getBalance(): int
    {
        return (int) $this->getInt('balance');
    }

    /** Бонусы, целые рубли без копеек; точная сумма — getBonusBalanceKopeks(). */
    public function getBonusBalance(): int
    {
        return (int) $this->getInt('bonusBalance');
    }

    /** Денежные средства, в копейках. */
    public function getBalanceKopeks(): int
    {
        return (int) $this->getInt('balanceKopeks');
    }

    /** Бонусы, в копейках. */
    public function getBonusBalanceKopeks(): int
    {
        return (int) $this->getInt('bonusBalanceKopeks');
    }
}
