<?php

declare(strict_types=1);

namespace App\Queries;

use App\Foundation\BaseData;
use Spatie\LaravelData\Attributes\MapInputName;

final class GetAdminUsersQuery extends BaseData
{
    public function __construct(
        public ?string $search = null,
        public ?int $role = null,
        #[MapInputName('per_page')]
        public int $perPage = 10,
        public int $page = 1,
    ) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'search'   => ['nullable', 'string', 'max:255'],
            'role'     => ['nullable', 'integer', 'min:0'],
            'per_page' => ['sometimes', 'required', 'integer', 'in:5,10,25,50,100'],
            'page'     => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}
