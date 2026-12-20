<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Unit\Support;

use Jonathan8312\Siigo\Support\IdempotencyKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdempotencyKeyTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function validKeys(): array
    {
        return [
            'single character' => ['a'],
            'letters and digits' => ['Order1001'],
            'digits only' => ['1234567890'],
            'exactly 30 characters' => [str_repeat('a', 30)],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidKeys(): array
    {
        return [
            'empty' => [''],
            'hyphen' => ['order-1001'],
            'underscore' => ['order_1001'],
            'space' => ['order 1001'],
            'accented letter' => ['pedidó1'],
            '31 characters' => [str_repeat('a', 31)],
            'trailing newline' => ["order1001\n"],
        ];
    }

    #[DataProvider('validKeys')]
    public function test_accepts_a_valid_key(string $key): void
    {
        IdempotencyKey::assertValid($key);

        $this->addToAssertionCount(1);
    }

    #[DataProvider('invalidKeys')]
    public function test_rejects_an_invalid_key(string $key): void
    {
        $this->expectException(\InvalidArgumentException::class);

        IdempotencyKey::assertValid($key);
    }

    public function test_the_error_message_includes_the_offending_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"order-1"');

        IdempotencyKey::assertValid('order-1');
    }
}
