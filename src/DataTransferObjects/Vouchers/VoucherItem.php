<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

/**
 * One line of a `DebtPayment` voucher. `value` is the GROSS amount
 * applied to the invoice balance, before the withholdings and discounts
 * listed here — confirmed against sandbox.
 */
final class VoucherItem
{
    /**
     * @param  list<VoucherTax>  $taxes
     * @param  list<VoucherDiscount>  $discounts
     */
    public function __construct(
        public readonly Due $due,
        public readonly float $value,
        public readonly array $taxes = [],
        public readonly array $discounts = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'due' => $this->due->toArray(),
            'taxes' => array_map(static fn (VoucherTax $tax): array => $tax->toArray(), $this->taxes),
            'discounts' => array_map(static fn (VoucherDiscount $discount): array => $discount->toArray(), $this->discounts),
            'value' => $this->value,
        ], static fn (mixed $value): bool => $value !== []);
    }
}
