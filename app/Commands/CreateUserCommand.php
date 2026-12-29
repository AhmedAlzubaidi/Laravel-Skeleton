<?php

declare(strict_types=1);

namespace App\Commands;

use App\Validation\Password;
use App\Validation\Username;
use App\Transformers\PasswordTransformer;
use Spatie\LaravelData\Attributes\WithTransformer;

class CreateUserCommand extends UserCommand
{
    /**
     * @param  list<int|string>|null  $roles
     */
    public function __construct(
        public string $username,
        public string $email,
        #[WithTransformer(PasswordTransformer::class)]
        public string $password,
        public ?array $roles = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            ...parent::rules(),
            'username' => ['required', ...Username::strict(), 'unique:users,username'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::strong()],
        ];
    }
}
