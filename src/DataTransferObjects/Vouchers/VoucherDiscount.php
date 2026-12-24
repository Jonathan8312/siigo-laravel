<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

/**
 * A discount applied to the balance — `id` from `Catalogs::expenses()`.
 */
final class VoucherDiscount
{
    public function __construct(
        public readonly int $id,
        public readonly float $value,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'value' => $this->value];
    }
}
