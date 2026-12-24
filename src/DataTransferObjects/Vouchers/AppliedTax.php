<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;

/**
 * A tax as returned on a voucher item. Sandbox returns only `id`,
 * `name` and `base`; `type`, `percentage` and `value` are documented by
 * Siigo but may be absent.
 */
final class AppliedTax
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $name,
        public readonly ?string $type,
        public readonly ?float $percentage,
        public readonly ?float $base,
        public readonly ?float $value,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: ArrayShape::int($data, 'id'),
            name: ArrayShape::nullableString($data, 'name'),
            type: ArrayShape::nullableString($data, 'type'),
            percentage: ArrayShape::nullableFloat($data, 'percentage'),
            base: ArrayShape::nullableFloat($data, 'base'),
            value: ArrayShape::nullableFloat($data, 'value'),
        );
    }
}
