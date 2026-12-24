<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Enums;

/**
 * `/v1/vouchers` -> `type`. `MiscIncome` is listed so responses decode,
 * but creating it is not supported yet (it needs `income.id`). Siigo
 * removed the `Detailed` voucher type.
 */
enum VoucherType: string
{
    case DebtPayment = 'DebtPayment';
    case AdvancePayment = 'AdvancePayment';
    case MiscIncome = 'MiscIncome';
}
