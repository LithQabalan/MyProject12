<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Redis;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/dashboard', function () {
   echo base64_decode(env('MUX_PRIVATE_KEY'));
});
Route::get('/check-redis', function () {
    try {
        Redis::set('test', 'Laravel works with Redis!');
        return Redis::get('test');
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});
