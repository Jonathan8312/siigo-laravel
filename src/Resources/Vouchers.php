<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Resources;

use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Voucher;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherData;
use Jonathan8312\Siigo\Http\Client;
use Jonathan8312\Siigo\Http\PaginatedResponse;
use Jonathan8312\Siigo\Support\PathSegment;

/**
 * `/v1/vouchers` — cash receipts from customers (recibos de caja).
 * Siigo documents no update, delete or annul endpoint. See
 * docs/vouchers.md.
 */
final class Vouchers
{
    public function __construct(private readonly Client $client) {}

    public function create(VoucherData $voucher, ?string $idempotencyKey = null): Voucher
    {
        $response = $this->client->post('v1/vouchers', $voucher->toArray(), $idempotencyKey);

        return Voucher::fromArray($this->decode($response->json()));
    }

    public function find(string $id): Voucher
    {
        $response = $this->client->get('v1/vouchers/'.PathSegment::from($id));

        return Voucher::fromArray($this->decode($response->json()));
    }

    /**
     * @return PaginatedResponse<Voucher>
     */
    public function all(
        ?string $name = null,
        ?\DateTimeInterface $createdStart = null,
        ?\DateTimeInterface $createdEnd = null,
        ?\DateTimeInterface $updatedStart = null,
        ?\DateTimeInterface $updatedEnd = null,
        int $page = 1,
        int $pageSize = 25,
    ): PaginatedResponse {
        $query = array_filter([
            'name' => $name,
            'created_start' => self::toRfc3339($createdStart),
            'created_end' => self::toRfc3339($createdEnd),
            'updated_start' => self::toRfc3339($updatedStart),
            'updated_end' => self::toRfc3339($updatedEnd),
            'page' => $page,
            'page_size' => $pageSize,
        ], static fn (mixed $value): bool => $value !== null);

        $response = $this->client->get('v1/vouchers', $query);

        return PaginatedResponse::fromResponse($response, Voucher::fromArray(...));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decode(mixed $json): array
    {
        return is_array($json) ? $json : [];
    }

    private static function toRfc3339(?\DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return (new \DateTimeImmutable('@'.$date->getTimestamp()))->format('Y-m-d\TH:i:s\Z');
    }
}
