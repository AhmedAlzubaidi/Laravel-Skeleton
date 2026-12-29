<?php

declare(strict_types=1);

namespace App\Commands;

use App\Foundation\BaseData;
use App\Validation\Password;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Route;
use App\Transformers\PasswordTransformer;
use Spatie\LaravelData\Attributes\WithTransformer;

final class SaveAdminUserCommand extends BaseData
{
    /**
     * @param  list<int|string>  $roles
     */
    public function __construct(
        public string $username,
        public string $email,
        public array $roles,
        #[WithTransformer(PasswordTransformer::class)]
        public ?string $password = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $editing = Route::current()?->hasParameter('user');
        $rules   = $editing ? UpdateUserCommand::rules() : CreateUserCommand::rules();

        return [
            'username'              => $rules['username'],
            'email'                 => [...$rules['email'], 'string', 'max:255'],
            'password'              => $editing
                ? ['bail', 'sometimes', 'nullable', 'string', 'confirmed', Password::strong()]
                : ['bail', 'string', ...$rules['password']],
            'password_confirmation' => ['nullable', 'string', 'same:password'],
            'roles'                 => ['required', 'array', 'list'],
            'roles.*'               => ['bail', 'required', 'integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'web')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            ...CreateUserCommand::messages(),
            'roles.required' => 'Select at least one role.',
            'roles.*.exists' => 'Choose a role from the list.',
        ];
    }
}
