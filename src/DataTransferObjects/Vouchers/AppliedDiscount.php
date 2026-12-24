<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;

/**
 * A discount as returned on a voucher item.
 */
final class AppliedDiscount
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $name,
        public readonly float $value,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: ArrayShape::int($data, 'id'),
            name: ArrayShape::nullableString($data, 'name'),
            value: ArrayShape::float($data, 'value'),
        );
    }
}
