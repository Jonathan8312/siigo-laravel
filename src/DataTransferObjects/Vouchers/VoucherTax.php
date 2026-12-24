<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

/**
 * A withholding practiced by the customer at payment time (e.g.
 * ReteICA) — `id` from `Catalogs::taxes()`, `base` the amount it is
 * calculated on. Do not repeat here a withholding already sent in the
 * invoice's `retentions`: the invoice balance is already net of it.
 */
final class VoucherTax
{
    public function __construct(
        public readonly int $id,
        public readonly float $base,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'base' => $this->base];
    }
}
