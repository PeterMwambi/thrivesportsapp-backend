<?php

namespace App\Modules\Profile;

class ProfileDTO
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?string $firstname,
        public readonly ?string $lastname,
        public readonly ?string $phoneNumber,
        public readonly ?string $gender,
        public readonly array $providedFields,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            email: $data['email'] ?? null,
            firstname: $data['firstname'] ?? null,
            lastname: $data['lastname'] ?? null,
            phoneNumber: $data['phone_number'] ?? null,
            gender: $data['gender'] ?? null,
            providedFields: array_keys($data),
        );
    }
}
