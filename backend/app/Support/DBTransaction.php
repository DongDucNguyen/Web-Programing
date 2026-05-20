<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

final class DBTransaction
{
    public static function run(Closure $callback, int $attempts = 1): mixed
    {
        return DB::transaction($callback, max(1, $attempts));
    }
}
