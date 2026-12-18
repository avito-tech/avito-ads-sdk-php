<?php

declare(strict_types=1);

namespace AvitoAds\Model\Pagination;

/**
 * Страница результатов list-метода.
 *
 * Содержит общее число записей по фильтру (total), массив типизированных
 * сущностей текущей страницы и остаток API-баллов из заголовка ответа.
 *
 * Некоторые списки (счётчики и цели счётчика) total не возвращают: такая страница
 * создаётся через withoutTotal(), getTotal() у неё — 0, hasTotal() — false, а
 * hasNextPage() определяется по заполненности страницы.
 *
 * @template T
 * @implements \IteratorAggregate<int, T>
 */
final class PaginatedResult implements \IteratorAggregate, \Countable
{
    /** @var int Общее количество записей по фильтру. */
    private $total;

    /** @var array<int, mixed> Сущности текущей страницы. */
    private $items;

    /** @var int Текущая страница. */
    private $page;

    /** @var int Размер страницы. */
    private $limit;

    /** @var int|null Остаток API-баллов. */
    private $apiPointBalance;

    /** @var bool API вернул total. */
    private $hasTotal = true;

    /**
     * @param array<int, mixed> $items
     */
    public function __construct(int $total, array $items, int $page, int $limit, ?int $apiPointBalance = null)
    {
        $this->total = $total;
        $this->items = $items;
        $this->page = $page;
        $this->limit = $limit;
        $this->apiPointBalance = $apiPointBalance;
    }

    /**
     * Создаёт страницу списка, для которого API не возвращает total (счётчики и цели счётчика).
     *
     * getTotal() у такой страницы — 0, hasNextPage() — true, если страница заполнена
     * полностью (элементов ровно limit).
     *
     * @param array<int, mixed> $items
     * @return self<mixed>
     */
    public static function withoutTotal(array $items, int $page, int $limit, ?int $apiPointBalance = null): self
    {
        $result = new self(0, $items, $page, $limit, $apiPointBalance);
        $result->hasTotal = false;

        return $result;
    }

    /**
     * Общее количество записей по фильтру.
     *
     * 0, если API total не возвращает (см. hasTotal()): это не «записей нет».
     */
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * Вернул ли API общее количество записей. false — у списков счётчиков и целей счётчика.
     */
    public function hasTotal(): bool
    {
        return $this->hasTotal;
    }

    /**
     * Сущности текущей страницы.
     *
     * @return array<int, mixed>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getApiPointBalance(): ?int
    {
        return $this->apiPointBalance;
    }

    /**
     * Есть ли следующая страница.
     *
     * Исходя из total и текущей позиции; если API total не вернул (hasTotal() — false) —
     * по заполненности: пришло ровно limit элементов — следующая страница может быть,
     * меньше — это последняя.
     */
    public function hasNextPage(): bool
    {
        if (!$this->hasTotal) {
            return count($this->items) === $this->limit;
        }

        return ($this->page * $this->limit) < $this->total;
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return \ArrayIterator<int, mixed>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }
}
