<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Unit\Support;

use Jonathan8312\Siigo\Support\PathSegment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathSegmentTest extends TestCase
{
    public function test_keeps_a_guid_unchanged(): void
    {
        $id = '63f918c2-ca65-4edc-a7db-66bcdd5159fb';

        $this->assertSame($id, PathSegment::from($id));
    }

    public function test_encodes_characters_that_are_not_separators(): void
    {
        $this->assertSame('a%20b%252F', PathSegment::from('a b%2F'));
    }

    #[DataProvider('unsafeIds')]
    public function test_rejects_ids_that_could_change_the_endpoint(string $id): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PathSegment::from($id);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeIds(): array
    {
        return [
            'empty' => [''],
            'current directory' => ['.'],
            'parent directory' => ['..'],
            'slash' => ['abc/annul'],
            'backslash' => ['abc\\annul'],
            'query' => ['abc?x=1'],
            'fragment' => ['abc#x'],
            'newline' => ["abc\n"],
        ];
    }
}
