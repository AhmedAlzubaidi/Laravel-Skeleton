<?php

declare(strict_types=1);

namespace App\Commands;

use App\Foundation\BaseData;
use App\Validation\Username;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

abstract class UserCommand extends BaseData
{
    public static function authorize(Request $request): bool
    {
        return $request->missing('roles') || Gate::allows('assignRoles');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'password_confirmation' => ['nullable', 'string', 'same:password'],
            'roles'                 => ['sometimes', 'array', 'list'],
            'roles.*'               => ['bail', 'required', 'integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'web')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'username.regex' => Username::message(),
            'roles.*.exists' => 'Choose a role from the list.',
        ];
    }
}
