<?php

namespace App\Modules\RecycleBin;

class RecycleBinDTO
{
    public function __construct(
        public readonly ?string $search,
        public readonly ?string $type,
        public readonly int $perPage,
        public readonly int $page,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            search: $data['search'] ?? null,
            type: $data['type'] ?? null,
            perPage: (int) ($data['per_page'] ?? 10),
            page: (int) ($data['page'] ?? 1),
        );
    }
}
