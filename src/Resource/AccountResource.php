<?php

declare(strict_types=1);

namespace AvitoAds\Resource;

use AvitoAds\Enum\LegalType;
use AvitoAds\Exception\ConfigurationException;
use AvitoAds\Exception\ValidationException;
use AvitoAds\Model\Account;
use AvitoAds\Model\Balance;
use AvitoAds\Model\CreatedAccount;
use AvitoAds\Model\EntityTree;

/**
 * Методы работы с аккаунтом: реквизиты, баланс, дерево кампаний, создание тестового аккаунта.
 */
final class AccountResource extends AbstractResource
{
    /**
     * Реквизиты текущего аккаунта.
     *
     * GET /v1/account/{accountID}
     *
     * Право ключа: `public` — есть у любого действующего ключа аккаунта, которому доступен API.
     */
    public function get(): Account
    {
        $response = $this->http->request('GET', $this->accountPath());
        $data = $response->getData();
        $account = isset($data['account']) && is_array($data['account']) ? $data['account'] : $data;

        return Account::fromArray($account);
    }

    /**
     * Баланс текущего аккаунта (рубли и бонусы).
     *
     * GET /v1/account/{accountID}/balance
     *
     * Право ключа: `billing.read`.
     *
     * `getBalance()` и `getBonusBalance()` — целые рубли без копеек; точная сумма —
     * в `getBalanceKopeks()` и `getBonusBalanceKopeks()`.
     */
    public function getBalance(): Balance
    {
        $response = $this->http->request('GET', $this->accountPath('balance'));

        return Balance::fromArray($response->getData());
    }

    /**
     * Дерево кампаний, групп и креативов аккаунта: для каждой сущности — ID и название.
     *
     * GET /v1/account/{accountID}/entity-tree
     *
     * Право ключа: `public` — есть у любого действующего ключа аккаунта, которому доступен API.
     *
     * Без ID (пустой массив) возвращает дерево всех кампаний аккаунта. С ID — только
     * перечисленные кампании; чужие и несуществующие ID API молча пропускает, порядок
     * ответа может не совпадать с порядком ID. За один вызов передавайте не больше
     * ~1000 ID: длинный адрес запроса отклоняется (414); для всего аккаунта ID не нужны.
     *
     * @param array<int, int|string> $campaignIds ID кампаний; [] — все кампании аккаунта
     *
     * @throws ValidationException если ID не целое число
     */
    public function getEntityTree(array $campaignIds = []): EntityTree
    {
        $ids = [];
        foreach ($campaignIds as $id) {
            if (is_string($id) && preg_match('/^-?\d+$/', $id) === 1) {
                $id = (int) $id;
            }
            if (!is_int($id)) {
                throw new ValidationException(sprintf(
                    'ID кампании должен быть целым числом, передано: %s.',
                    is_scalar($id) ? var_export($id, true) : gettype($id)
                ));
            }
            $ids[] = $id;
        }

        $response = $this->http->request(
            'GET',
            $this->withQuery($this->accountPath('entity-tree'), ['campaignIDs' => $ids])
        );

        return EntityTree::fromArray($response->getData());
    }

    /**
     * Создаёт тестовый аккаунт. Доступно только в песочнице.
     *
     * POST /v1/account/{accountID}
     *
     * Права ключа не проверяются: метод работает только в песочнице, нужен OAuth-токен.
     *
     * Вместе с аккаунтом API готовит тестовые кампании, группы и креативы — асинхронно,
     * после подготовки договора оферты: успешный ответ не гарантирует, что они уже есть,
     * они могут появиться позже или не создаться. Если часть данных не подготовилась,
     * API отвечает `207 Multi-Status`: аккаунт создан, причины — в CreatedAccount::getWarnings().
     *
     * Порядок параметров соответствует swagger 1.4.0: сначала обязательные поля
     * (`legalType` обязателен), затем необязательные `actualAddress` и `kpp`.
     *
     * @param string               $legalType     см. \AvitoAds\Enum\LegalType
     * @param array<string, mixed> $contact       контактное лицо: ['name' => ..., 'phone' => ...]
     * @param string|null          $actualAddress фактический адрес; если не передан, API берёт legalAddress
     * @param string|null          $kpp           КПП организации
     *
     * @throws ValidationException если legalType не из LegalType
     */
    public function createSandboxAccount(
        string $inn,
        string $shortName,
        string $longName,
        string $ogrn,
        string $legalAddress,
        string $legalType,
        array $contact,
        ?string $actualAddress = null,
        ?string $kpp = null
    ): CreatedAccount {
        LegalType::assertValid($legalType);
        if ($contact === []) {
            throw new ConfigurationException('Для создания аккаунта необходимо передать контактное лицо (contact).');
        }

        $body = [
            'inn' => $inn,
            'shortName' => $shortName,
            'longName' => $longName,
            'ogrn' => $ogrn,
            'legalAddress' => $legalAddress,
            'legalType' => $legalType,
            'contact' => $contact,
        ];
        if ($actualAddress !== null) {
            $body['actualAddress'] = $actualAddress;
        }
        if ($kpp !== null) {
            $body['kpp'] = $kpp;
        }

        $response = $this->http->request('POST', $this->accountPath(), $body);

        return CreatedAccount::fromArray($response->getData());
    }
}
