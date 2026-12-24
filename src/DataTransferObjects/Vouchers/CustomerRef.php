<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\DataTransferObjects\Vouchers;

/**
 * The customer who pays — must already exist in Siigo and be active.
 */
final class CustomerRef
{
    public function __construct(
        public readonly string $identification,
        public readonly int $branchOffice = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identification' => $this->identification,
            'branch_office' => $this->branchOffice,
        ];
    }
}
