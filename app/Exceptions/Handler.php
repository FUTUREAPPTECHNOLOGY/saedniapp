<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use App\Exceptions\PendingSubscriptionException;
use App\Exceptions\PendingTowingPaymentException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    use ApiResponse;

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e): void {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    private function handleApiException(Request $request, Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return $this->error(
                __('messages.validation_error'),
                422,
                $e->errors()
            );
        }

        if ($e instanceof ModelNotFoundException) {
            $model = class_basename($e->getModel());
            return $this->error(__('messages.not_found', ['item' => $model]), 404);
        }

        if ($e instanceof AuthenticationException) {
            return $this->error(__('messages.unauthenticated'), 401);
        }

        if ($e instanceof AuthorizationException) {
            return $this->error(__('messages.unauthorized'), 403);
        }

        if ($e instanceof PendingSubscriptionException || $e instanceof PendingTowingPaymentException) {
            return $e->render();
        }

        if ($e instanceof NotFoundHttpException) {
            return $this->error(__('messages.route_not_found'), 404);
        }

        if ($e instanceof TooManyRequestsHttpException) {
            return $this->error(__('messages.too_many_requests'), 429);
        }

        return $this->error(
            config('app.debug') ? $e->getMessage() : __('messages.server_error'),
            500
        );
    }
}
