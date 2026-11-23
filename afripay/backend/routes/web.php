<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name'    => config('app.name', 'AfriPay'),
        'status'  => 'operational',
        'version' => '1.0.0',
        'docs'    => url('/api/v1/health'),
    ]);
});
