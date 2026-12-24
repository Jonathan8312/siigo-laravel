<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;

/**
 * A voucher item as returned by Siigo. `due` is null when Siigo omits
 * it.
 */
final class VoucherItemDetails
{
    /**
     * @param  list<AppliedTax>  $taxes
     * @param  list<AppliedDiscount>  $discounts
     */
    public function __construct(
        public readonly ?Due $due,
        public readonly float $value,
        public readonly array $taxes,
        public readonly array $discounts,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $due = $data['due'] ?? null;

        return new self(
            due: is_array($due) ? Due::fromArray($due) : null,
            value: ArrayShape::float($data, 'value'),
            taxes: self::mapList($data['taxes'] ?? null, AppliedTax::fromArray(...)),
            discounts: self::mapList($data['discounts'] ?? null, AppliedDiscount::fromArray(...)),
        );
    }

    /**
     * @template TItem
     *
     * @param  \Closure(array<array-key, mixed>): TItem  $mapItem
     * @return list<TItem>
     */
    private static function mapList(mixed $json, \Closure $mapItem): array
    {
        if (! is_array($json)) {
            return [];
        }

        $items = [];

        foreach ($json as $entry) {
            if (is_array($entry)) {
                $items[] = $mapItem($entry);
            }
        }

        return $items;
    }
}
