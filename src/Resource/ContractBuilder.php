<?php

declare(strict_types=1);

namespace AvitoAds\Resource;

use AvitoAds\Enum\ContractAction;
use AvitoAds\Enum\ContractCounterpartyType;
use AvitoAds\Enum\ContractSubject;
use AvitoAds\Enum\ContractType;
use AvitoAds\Exception\ValidationException;

/**
 * Конструктор тела запроса для создания договора.
 *
 * Инкапсулирует правила обязательности полей по типу договора и проверяет их
 * до отправки, чтобы вместо ответа 400 от API вернуть понятную ошибку валидации.
 *
 * Правила по типу — таблица «Что обязательно по типу» документации API:
 *
 *     Тип           Обязательно             Нельзя
 *     service       subject, date           cid
 *     intermediary  subject, object, date   cid
 *     external      cid                     parentId, number, subject, object
 *
 * Номер договора (number) необязателен для service и intermediary; date для
 * external необязательна.
 *
 * Поле intermediary (данные исполнителя) обязательно, если не задан parentId,
 * и недопустимо, если parentId задан (доп. соглашение).
 *
 * Флаги isReportingRequired и isFundsAllocationToPrincipal необязательны для
 * любого типа: не заданный флаг в тело не попадает, и API подставляет false.
 */
final class ContractBuilder
{
    /** @var array<string, mixed> */
    private $data = [];

    public static function create(): self
    {
        return new self();
    }

    /**
     * Быстрый старт для договора на оказание услуг.
     */
    public static function service(): self
    {
        return (new self())->type(ContractType::SERVICE);
    }

    /**
     * Быстрый старт для посреднического договора.
     */
    public static function intermediaryContract(): self
    {
        return (new self())->type(ContractType::INTERMEDIARY);
    }

    /**
     * Быстрый старт для внешнего договора.
     *
     * Для external обязателен cid; parentId, number, subject и object передавать нельзя.
     */
    public static function external(string $cid): self
    {
        return (new self())->type(ContractType::EXTERNAL)->cid($cid);
    }

    public function advertiser(int $advertiserId): self
    {
        $this->data['advertiserId'] = $advertiserId;

        return $this;
    }

    /**
     * @param string $type см. \AvitoAds\Enum\ContractType
     */
    public function type(string $type): self
    {
        ContractType::assertValid($type);
        $this->data['type'] = $type;

        return $this;
    }

    /**
     * Тип контрагента (поле API `description`).
     *
     * @param string $counterpartyType см. \AvitoAds\Enum\ContractCounterpartyType
     */
    public function counterpartyType(string $counterpartyType): self
    {
        ContractCounterpartyType::assertValid($counterpartyType);
        $this->data['description'] = $counterpartyType;

        return $this;
    }

    /**
     * Предмет договора. Обязателен для service и intermediary; для external передавать нельзя.
     *
     * @param string $subject см. \AvitoAds\Enum\ContractSubject
     */
    public function subject(string $subject): self
    {
        ContractSubject::assertValid($subject);
        $this->data['subject'] = $subject;

        return $this;
    }

    /**
     * Действие по договору (поле `object`). Обязательно для intermediary; для external передавать нельзя.
     *
     * @param string $object см. \AvitoAds\Enum\ContractAction
     */
    public function object(string $object): self
    {
        ContractAction::assertValid($object);
        $this->data['object'] = $object;

        return $this;
    }

    /**
     * CID внешнего договора. Обязателен для external; для service и intermediary передавать нельзя.
     */
    public function cid(string $cid): self
    {
        $this->data['cid'] = $cid;

        return $this;
    }

    /**
     * Дата договора. Обязательна для service и intermediary, для external — необязательна.
     *
     * @param string $date дата в формате YYYY-MM-DD
     */
    public function date(string $date): self
    {
        $this->data['date'] = $date;

        return $this;
    }

    /**
     * Номер договора. Необязателен для service и intermediary; для external передавать нельзя.
     */
    public function number(string $number): self
    {
        $this->data['number'] = $number;

        return $this;
    }

    /**
     * Обязанность исполнителя отчитываться по креативам (`isReportingRequired`).
     *
     * Необязательно: если не задано, поле не передаётся и API подставляет false.
     */
    public function reportingRequired(bool $value): self
    {
        $this->data['isReportingRequired'] = $value;

        return $this;
    }

    /**
     * Средства на размещение рекламы идут в сторону принципала (`isFundsAllocationToPrincipal`).
     *
     * Необязательно: если не задано, поле не передаётся и API подставляет false.
     */
    public function fundsAllocationToPrincipal(bool $value): self
    {
        $this->data['isFundsAllocationToPrincipal'] = $value;

        return $this;
    }

    /**
     * ID основного договора — для доп. соглашения (тогда intermediary передавать нельзя).
     * Для external передавать нельзя.
     */
    public function parentId(int $parentId): self
    {
        $this->data['parentId'] = $parentId;

        return $this;
    }

    /**
     * Данные исполнителя (посредника).
     *
     * @param array<string, mixed> $intermediary
     */
    public function intermediary(array $intermediary): self
    {
        $this->data['intermediary'] = $intermediary;

        return $this;
    }

    /**
     * Проверяет и собирает тело запроса.
     *
     * @return array<string, mixed>
     * @throws ValidationException при нарушении правил по типу договора
     */
    public function build(): array
    {
        $this->require('advertiserId', 'Не задан advertiserId.');
        $this->require('type', 'Не задан type договора.');
        $this->require('description', 'Не задан тип контрагента (counterpartyType).');

        $type = $this->data['type'];
        $hasParent = isset($this->data['parentId']);

        if ($type === ContractType::EXTERNAL) {
            $this->require('cid', 'Для договора типа external обязателен cid.');
            $this->forbid($type, ['parentId', 'number', 'subject', 'object']);
        }

        if ($type === ContractType::SERVICE || $type === ContractType::INTERMEDIARY) {
            $this->require('subject', sprintf('Для договора типа %s обязателен subject.', $type));
            if ($type === ContractType::INTERMEDIARY) {
                $this->require('object', 'Для договора типа intermediary обязателен object.');
            }
            $this->require('date', sprintf('Для договора типа %s обязательна date.', $type));
            $this->forbid($type, ['cid']);
        }

        $hasIntermediary = isset($this->data['intermediary']);
        if ($hasParent && $hasIntermediary) {
            throw new ValidationException('Для доп. соглашения (задан parentId) нельзя передавать intermediary.');
        }
        if (!$hasParent && !$hasIntermediary) {
            throw new ValidationException('Не задан parentId — необходимо передать данные исполнителя (intermediary).');
        }

        return $this->data;
    }

    private function require(string $key, string $message): void
    {
        if (!array_key_exists($key, $this->data)) {
            throw new ValidationException($message);
        }
    }

    /**
     * Бросает исключение, если задано хотя бы одно из полей, недопустимых для типа договора.
     *
     * @param string[] $keys
     */
    private function forbid(string $type, array $keys): void
    {
        $present = array_values(array_filter($keys, function (string $key): bool {
            return array_key_exists($key, $this->data);
        }));
        if ($present !== []) {
            throw new ValidationException(sprintf(
                'Для договора типа %s нельзя передавать %s.',
                $type,
                implode(', ', $present)
            ));
        }
    }
}
