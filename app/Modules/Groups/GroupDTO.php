<?php

namespace App\Modules\Groups;

class GroupDTO
{
    public function __construct(
        public readonly int $school_id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly array $coach_ids,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            school_id: (int) $data['school_id'],
            name: $data['name'],
            description: $data['description'] ?? null,
            coach_ids: $data['coach_ids'] ?? [],
        );
    }

    /**
     * Data for groups table.
     */
    public function toGroupTable(): array
    {
        return [
            'school_id' => $this->school_id,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }

    /**
     * Coach IDs for group assignment.
     */
    public function coachIds(): array
    {
        return $this->coach_ids;
    }
}
