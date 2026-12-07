<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\Facades\Route;
use App\LegacyRedirectException;

Route::any('/{path?}', static function () {
    ob_start();
    try {
        require base_path('app/bootstrap.php');
        require base_path('routes/legacy.php');

        return response((string) ob_get_clean(), http_response_code() ?: 200);
    } catch (LegacyRedirectException $exception) {
        ob_end_clean();

        return redirect()->to($exception->target);
    }
})
    ->where('path', '.*')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        ValidateCsrfToken::class,
    ]);
