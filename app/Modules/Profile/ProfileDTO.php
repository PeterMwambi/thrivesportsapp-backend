<?php

namespace App\Modules\Profile;

use Illuminate\Http\UploadedFile;

class ProfileDTO
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?string $firstname,
        public readonly ?string $lastname,
        public readonly ?string $phoneNumber,
        public readonly ?string $gender,
        public readonly ?UploadedFile $image,
        public readonly bool $removeImage,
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
            image: $data['image'] ?? null,
            removeImage: (bool) ($data['remove_image'] ?? false),
            providedFields: array_keys($data),
        );
    }
}
