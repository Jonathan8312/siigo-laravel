<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\Enums\VoucherType;

/**
 * The payload sent to `POST /v1/vouchers`.
 *
 * {@see VoucherType::DebtPayment} requires `items`;
 * {@see VoucherType::AdvancePayment} takes none. `MiscIncome` is not
 * supported for creation yet.
 */
final class VoucherData
{
    /**
     * @param  list<VoucherItem>  $items
     */
    public function __construct(
        public readonly DocumentRef $document,
        public readonly string $date,
        public readonly VoucherType $type,
        public readonly CustomerRef $customer,
        public readonly Payment $payment,
        public readonly array $items = [],
        public readonly ?int $number = null,
        public readonly ?int $costCenter = null,
        public readonly ?Currency $currency = null,
        public readonly ?string $observations = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'document' => $this->document->toArray(),
            'number' => $this->number,
            'date' => $this->date,
            'type' => $this->type->value,
            'customer' => $this->customer->toArray(),
            'cost_center' => $this->costCenter,
            'currency' => $this->currency?->toArray(),
            'items' => array_map(static fn (VoucherItem $item): array => $item->toArray(), $this->items),
            'payment' => $this->payment->toArray(),
            'observations' => $this->observations,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }
}
