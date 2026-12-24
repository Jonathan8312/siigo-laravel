<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

/**
 * The payment method — `id` from `Catalogs::paymentTypes('RC')`.
 * `value` is the money actually received: what the items apply to the
 * invoice minus their withholdings and discounts.
 */
final class Payment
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
        return [
            'id' => $this->id,
            'value' => $this->value,
        ];
    }
}
