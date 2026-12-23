<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Invoices;

use Jonathan8312\Siigo\Enums\InvoiceTaxpayer;

/**
 * A line item sent when creating/updating an invoice. `discount` is a
 * plain number here — whether Siigo interprets it as a percentage or
 * an absolute value depends on the invoice's document type
 * (`Catalogs\DocumentType::$discountType`). `warehouse` is a plain id.
 * Siigo returns both enriched/expanded on the response — see
 * {@see InvoiceItemDetails}.
 *
 * `taxBase` and `taxpayer` are required together when `price` is `0`
 * — a gift/obsequio line — to state the item's real value for DIAN
 * purposes and who bears its VAT.
 *
 * `taxedPrice` is the unit price with taxes included, with at most 2
 * decimals (Siigo rejects more with `invalid_amount`). When it is sent,
 * Siigo uses it instead of `price` (still a required field) and works
 * out the base and the tax itself.
 */
final class InvoiceItem
{
    /**
     * @param  list<ItemTaxRef>  $taxes  Max 2 per item, no two of the same type.
     */
    public function __construct(
        public readonly string $code,
        public readonly float $quantity,
        public readonly float $price,
        public readonly ?string $description = null,
        public readonly ?float $discount = null,
        public readonly ?int $warehouse = null,
        public readonly array $taxes = [],
        public readonly ?float $taxBase = null,
        public readonly ?InvoiceTaxpayer $taxpayer = null,
        public readonly ?float $taxedPrice = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'code' => $this->code,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'taxed_price' => $this->taxedPrice,
            'discount' => $this->discount,
            'warehouse' => $this->warehouse,
            'taxes' => array_map(static fn (ItemTaxRef $tax): array => $tax->toArray(), $this->taxes),
            'tax_base' => $this->taxBase,
            'taxpayer' => $this->taxpayer?->value,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }
}
