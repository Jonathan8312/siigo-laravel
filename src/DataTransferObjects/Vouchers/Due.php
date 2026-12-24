<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Support\ArrayShape;

/**
 * The sales invoice installment a voucher item pays.
 *
 * `prefix` is the invoice `name` without its consecutive (invoice
 * `FV-222-644` -> prefix `FV-222`), NOT the invoice's `prefix` field —
 * confirmed against sandbox.
 */
final class Due
{
    public function __construct(
        public readonly string $prefix,
        public readonly int $consecutive,
        public readonly int $quote,
        public readonly ?string $date = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'prefix' => $this->prefix,
            'consecutive' => $this->consecutive,
            'quote' => $this->quote,
            'date' => $this->date,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            prefix: ArrayShape::string($data, 'prefix'),
            consecutive: ArrayShape::int($data, 'consecutive'),
            quote: ArrayShape::int($data, 'quote'),
            date: ArrayShape::nullableString($data, 'date'),
        );
    }
}
