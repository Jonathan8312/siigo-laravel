<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Support;

/**
 * @internal Turns a caller-supplied identifier into a single URL path
 * segment, so an id can never change which endpoint a request reaches.
 * Separators and dot segments are rejected rather than encoded, since a
 * server may decode them again.
 */
final class PathSegment
{
    private const FORBIDDEN = '~[/\\\\?#\x00-\x1F\x7F]~';

    public static function from(string $id): string
    {
        if (in_array($id, ['', '.', '..'], true) || preg_match(self::FORBIDDEN, $id) === 1) {
            throw new \InvalidArgumentException(
                'A Siigo resource id must be a non-empty value without "/", "\\", "?", "#" or control characters.'
            );
        }

        return rawurlencode($id);
    }
}
