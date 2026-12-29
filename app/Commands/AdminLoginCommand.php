<?php

declare(strict_types=1);

namespace App\Commands;

use App\Foundation\BaseData;

final class AdminLoginCommand extends BaseData
{
    public function __construct(
        public string $login,
        public string $password,
        public bool $remember = false,
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'login'    => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
