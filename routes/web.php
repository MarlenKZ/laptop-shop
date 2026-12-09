<?php

use Illuminate\Support\Facades\Route;

// Закрытая админ-панель (доступна только после входа через Fortify)
Route::middleware(['auth'])->group(function () {
    Route::view('/admin/{any?}', 'app')->where('any', '.*');
});

// Публичная витрина (отдаёт Vue-приложение, не перехватывая login/logout/api)
Route::view('/{any?}', 'app')
    ->where('any', '^(?!login|logout|register|forgot-password|reset-password|api|up).*$');


