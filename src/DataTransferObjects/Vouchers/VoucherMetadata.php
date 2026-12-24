<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;

/**
 * Kept as a raw string, same rationale as `Invoices\InvoiceMetadata`.
 */
final class VoucherMetadata
{
    public function __construct(
        public readonly ?string $created,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            created: ArrayShape::nullableString($data, 'created'),
        );
    }
}
