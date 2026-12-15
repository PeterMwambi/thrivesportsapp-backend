<?php

namespace App\Modules\Terms;

class TermDTO
{
    public function __construct(
        public readonly string $name,
        public readonly int $year,
        public readonly string $start_date,
        public readonly string $end_date,
        public readonly ?string $description,
        public readonly string $status,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            year: (int) $data['year'],
            start_date: $data['start_date'],
            end_date: $data['end_date'],
            description: $data['description'] ?? null,
            status: $data['status'] ?? 'upcoming',
        );
    }

    /**
     * Data for terms table.
     */
    public function toTermTable(): array
    {
        return [
            'name' => $this->name,
            'year' => $this->year,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'description' => $this->description,
            'status' => $this->status,
        ];
    }
}
