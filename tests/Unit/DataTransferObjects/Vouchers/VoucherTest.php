<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Unit\DataTransferObjects\Vouchers;

use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Voucher;
use Jonathan8312\Siigo\Enums\VoucherType;
use PHPUnit\Framework\TestCase;

final class VoucherTest extends TestCase
{
    public function test_decodes_a_sandbox_response_with_a_withholding(): void
    {
        $voucher = Voucher::fromArray([
            'id' => 'abc-123',
            'document' => ['id' => 2371],
            'number' => 2891,
            'name' => 'RC-1-2891',
            'date' => '2026-12-24',
            'type' => 'DebtPayment',
            'customer' => ['id' => 'c-1', 'identification' => '900123456', 'branch_office' => 0],
            'items' => [[
                'due' => ['prefix' => 'FV-222', 'consecutive' => 643, 'quote' => 1, 'date' => '2026-12-24'],
                'value' => 100000,
                'taxes' => [['id' => 1280, 'name' => 'ReteICA 8', 'base' => 100000]],
                'discounts' => [['id' => 19100, 'name' => 'Ajuste', 'value' => 1000]],
            ]],
            'payment' => ['id' => 11231, 'name' => 'Transferencia', 'value' => 99200],
            'metadata' => ['created' => '2026-12-23T19:12:38.003'],
        ]);

        $this->assertSame(VoucherType::DebtPayment, $voucher->type);
        $this->assertSame(100000.0, $voucher->items[0]->value);
        $this->assertSame('FV-222', $voucher->items[0]->due?->prefix);
        $this->assertSame(100000.0, $voucher->items[0]->taxes[0]->base);
        $this->assertNull($voucher->items[0]->taxes[0]->value);
        $this->assertSame(1000.0, $voucher->items[0]->discounts[0]->value);
        $this->assertSame(99200.0, $voucher->payment?->value);
    }

    public function test_tolerates_a_minimal_response(): void
    {
        $voucher = Voucher::fromArray(['id' => 'abc-123', 'type' => 'SomethingNew']);

        $this->assertNull($voucher->type);
        $this->assertNull($voucher->payment);
        $this->assertSame([], $voucher->items);
    }
}
