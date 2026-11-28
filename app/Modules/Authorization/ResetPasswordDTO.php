<?php

namespace App\Modules\Authorization;

class ResetPasswordDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $token,
        public readonly string $newPassword,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            email: $data['email'],
            token: $data['token'],
            newPassword: $data['new_password'],
        );
    }
}
