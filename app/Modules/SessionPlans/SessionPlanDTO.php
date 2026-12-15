<?php

namespace App\Modules\SessionPlans;

class SessionPlanDTO
{
    public function __construct(
        public readonly int $coach_id,
        public readonly int $group_id,
        public readonly string $topic,
        public readonly ?string $objective,
        public readonly string $category,
        public readonly ?string $session_date,
        public readonly ?string $start_time,
        public readonly ?string $end_time,
        public readonly ?int $duration_minutes,
        public readonly ?string $location,
        public readonly ?array $equipment,
        public readonly ?array $activities,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            coach_id: (int) $data['coach_id'],
            group_id: (int) $data['group_id'],
            topic: $data['topic'],
            objective: $data['objective'] ?? null,
            category: $data['category'],
            session_date: $data['session_date'] ?? null,
            start_time: $data['start_time'] ?? null,
            end_time: $data['end_time'] ?? null,
            duration_minutes: isset($data['duration_minutes'])
                ? (int) $data['duration_minutes']
                : null,
            location: $data['location'] ?? null,
            equipment: $data['equipment'] ?? null,
            activities: $data['activities'] ?? null,
        );
    }

    /**
     * Data for session_plans table.
     */
    public function toSessionPlanTable(): array
    {
        return [
            'coach_id' => $this->coach_id,
            'group_id' => $this->group_id,
            'topic' => $this->topic,
            'objective' => $this->objective,
            'category' => $this->category,
            'session_date' => $this->session_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'duration_minutes' => $this->duration_minutes,
            'location' => $this->location,
            'equipment' => $this->equipment,
            'activities' => $this->activities,
        ];
    }
}
