<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Enums;

/**
 * `invoices.items[].taxpayer` — required whenever the item's `price` is `0`
 * (a gift/obsequio line), stating who bears the VAT. Accepts only these two
 * values on the "Crear Factura" page, "Facturar productos de obsequio"
 * section.
 */
enum InvoiceTaxpayer: string
{
    case Customer = 'Customer';
    case Company = 'Company';
}
