<?php

namespace App\Modules\Coaches;


readonly class CoachDTO
{
    public function __construct(
        public string $firstname,
        public string $lastname,
        public string $email,
        public ?string $phone_number,
        public ?string $gender,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            firstname: $data['firstname'],
            lastname: $data['lastname'],
            email: $data['email'],
            phone_number: $data['phone_number'] ?? null,
            gender: $data['gender'] ?? null,
        );
    }

    public function toCoachTable(int $userId): array
    {
        return [
            'user_id' => $userId,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'phone_number' => $this->phone_number,
            'gender' => $this->gender,
        ];
    }

    public function toUserTable(): array
    {
        return [
            'name' => trim("{$this->firstname} {$this->lastname}"),
            'email' => $this->email,
            'role' => 'coach',
            'must_change_password' => true,
        ];
    }
}
