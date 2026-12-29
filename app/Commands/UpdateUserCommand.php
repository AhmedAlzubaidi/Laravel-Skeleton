<?php

declare(strict_types=1);

namespace App\Commands;

use App\Validation\Password;
use App\Validation\Username;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Route;
use App\Transformers\PasswordTransformer;
use Spatie\LaravelData\Attributes\WithTransformer;

class UpdateUserCommand extends UserCommand
{
    /**
     * @param  list<int|string>|null  $roles
     */
    public function __construct(
        public string $username,
        public string $email,
        #[WithTransformer(PasswordTransformer::class)]
        public ?string $password = null,
        public ?array $roles = null,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (request()->isJson()) {
            return $properties;
        }

        if (array_key_exists('roles', $properties) && $properties['roles'] === null) {
            $properties['roles'] = [];
        }

        if (($properties['password'] ?? null) === null) {
            unset($properties['password']);
        }

        return $properties;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $userId = Route::current()?->parameter('user');

        return [
            ...parent::rules(),
            'username' => ['required', ...Username::strict(), Rule::unique('users', 'username')->ignore($userId)],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['bail', 'sometimes', 'required', 'string', 'confirmed', Password::strong()],
        ];
    }
}
