<?php

namespace App\Modules\AttendanceLists;

class AttendanceListDTO
{
    public function __construct(
        public readonly int $term_id,
        public readonly int $group_id,
        public readonly string $name,
        public readonly ?string $description,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            term_id: (int) $data['term_id'],
            group_id: (int) $data['group_id'],
            name: $data['name'],
            description: $data['description'] ?? null,
        );
    }

    /**
     * Data for attendance_lists table.
     */
    public function toAttendanceListTable(): array
    {
        return [
            'term_id' => $this->term_id,
            'group_id' => $this->group_id,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}
