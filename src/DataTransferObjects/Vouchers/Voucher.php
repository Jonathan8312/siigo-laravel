<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;
use Jonathan8312\Siigo\Enums\VoucherType;

/**
 * A voucher (recibo de caja) as returned by `POST`, `GET /{id}` and each
 * entry of the list's `results[]`. `type` uses `tryFrom()` so an
 * undocumented value never throws.
 */
final class Voucher
{
    /**
     * @param  list<VoucherItemDetails>  $items
     */
    public function __construct(
        public readonly string $id,
        public readonly ?DocumentRef $document,
        public readonly ?int $number,
        public readonly ?string $name,
        public readonly ?string $date,
        public readonly ?VoucherType $type,
        public readonly ?CustomerSummary $customer,
        public readonly ?int $costCenter,
        public readonly array $items,
        public readonly ?PaymentSummary $payment,
        public readonly ?string $observations,
        public readonly ?VoucherMetadata $metadata,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $document = $data['document'] ?? null;
        $customer = $data['customer'] ?? null;
        $payment = $data['payment'] ?? null;
        $metadata = $data['metadata'] ?? null;
        $type = $data['type'] ?? null;

        return new self(
            id: ArrayShape::string($data, 'id'),
            document: is_array($document) ? DocumentRef::fromArray($document) : null,
            number: ArrayShape::nullableInt($data, 'number'),
            name: ArrayShape::nullableString($data, 'name'),
            date: ArrayShape::nullableString($data, 'date'),
            type: is_string($type) ? VoucherType::tryFrom($type) : null,
            customer: is_array($customer) ? CustomerSummary::fromArray($customer) : null,
            costCenter: ArrayShape::nullableInt($data, 'cost_center'),
            items: self::mapList($data['items'] ?? null, VoucherItemDetails::fromArray(...)),
            payment: is_array($payment) ? PaymentSummary::fromArray($payment) : null,
            observations: ArrayShape::nullableString($data, 'observations'),
            metadata: is_array($metadata) ? VoucherMetadata::fromArray($metadata) : null,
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
