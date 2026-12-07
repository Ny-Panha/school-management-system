<?php

namespace App\Support;

use Illuminate\Http\Request;

final class ApiPagination
{
    public static function limit(Request $request, int $default = 20): int
    {
        $limit = (int) $request->integer('limit', $default);

        return max(1, min(100, $limit));
    }
}
