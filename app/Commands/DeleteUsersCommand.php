<?php

declare(strict_types=1);

namespace App\Commands;

use App\Foundation\BaseData;

final class DeleteUsersCommand extends BaseData
{
    /**
     * @param  list<int|string>  $ids
     */
    public function __construct(public array $ids) {}

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'ids'   => ['required', 'array', 'list', 'max:100'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
