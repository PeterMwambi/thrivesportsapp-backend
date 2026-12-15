<?php

namespace App\Modules\Students;

class StudentDTO
{
    public function __construct(
        public readonly int $school_id,
        public readonly int $group_id,
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly ?string $gender,
        public readonly ?string $grade,
        public readonly ?string $date_of_birth,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            school_id: (int) $data['school_id'],
            group_id: (int) $data['group_id'],
            first_name: $data['first_name'],
            last_name: $data['last_name'],
            gender: $data['gender'] ?? null,
            grade: $data['grade'] ?? null,
            date_of_birth: $data['date_of_birth'] ?? null,
        );
    }

    /**
     * Data for students table.
     */
    public function toStudentTable(): array
    {
        return [
            'school_id' => $this->school_id,
            'group_id' => $this->group_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'gender' => $this->gender,
            'grade' => $this->grade,
            'date_of_birth' => $this->date_of_birth,
        ];
    }
}
