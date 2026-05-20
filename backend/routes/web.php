<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'WorkforceAI Backend',
        'status'  => 'running',
        'api'     => url('/api'),
    ]);
});
