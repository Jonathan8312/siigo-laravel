<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Unit\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Vouchers\CustomerRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\DocumentRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Due;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Payment;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherData;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherDiscount;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherItem;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherTax;
use Jonathan8312\Siigo\Enums\VoucherType;
use PHPUnit\Framework\TestCase;

final class VoucherDataTest extends TestCase
{
    public function test_debt_payment_sends_gross_value_with_withholdings_and_discounts(): void
    {
        $voucher = new VoucherData(
            document: new DocumentRef(2371),
            date: '2026-12-23',
            type: VoucherType::DebtPayment,
            customer: new CustomerRef('900123456'),
            payment: new Payment(11231, 98200),
            items: [new VoucherItem(
                due: new Due('FV-222', 643, 1),
                value: 100000,
                taxes: [new VoucherTax(1280, 100000)],
                discounts: [new VoucherDiscount(19100, 1000)],
            )],
        );

        $this->assertSame([
            'document' => ['id' => 2371],
            'date' => '2026-12-23',
            'type' => 'DebtPayment',
            'customer' => ['identification' => '900123456', 'branch_office' => 0],
            'items' => [[
                'due' => ['prefix' => 'FV-222', 'consecutive' => 643, 'quote' => 1],
                'taxes' => [['id' => 1280, 'base' => 100000.0]],
                'discounts' => [['id' => 19100, 'value' => 1000.0]],
                'value' => 100000.0,
            ]],
            'payment' => ['id' => 11231, 'value' => 98200.0],
        ], $voucher->toArray());
    }

    public function test_advance_payment_omits_items(): void
    {
        $voucher = new VoucherData(
            document: new DocumentRef(2371),
            date: '2026-12-23',
            type: VoucherType::AdvancePayment,
            customer: new CustomerRef('900123456'),
            payment: new Payment(11231, 1000),
        );

        $this->assertArrayNotHasKey('items', $voucher->toArray());
    }
}
