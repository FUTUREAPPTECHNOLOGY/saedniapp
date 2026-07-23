<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * Enforces idempotency on payment-initiating endpoints.
 *
 * Client MUST send header: Idempotency-Key: <unique-value>
 * (UUID v4 recommended, 8-128 chars, per user scope)
 *
 * Behavior:
 * - First call with a key → executes controller, caches response for 24h
 * - Retry with same key + same body → returns cached response (no new charge)
 * - Retry with same key + different body → 422 idempotency_key_mismatch
 * - Concurrent requests with same key → one wins, other gets 409 in_progress
 * - Failed responses (4xx/5xx) are NOT cached — client can retry
 */
class EnforceIdempotency
{
    use ApiResponse;

    private const KEY_MIN_LENGTH = 8;
    private const KEY_MAX_LENGTH = 128;

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if (!is_string($key) || $key === '') {
            return $this->error(__('messages.idempotency_key_required'), 400);
        }

        $keyLen = strlen($key);
        if ($keyLen < self::KEY_MIN_LENGTH || $keyLen > self::KEY_MAX_LENGTH) {
            return $this->error(__('messages.idempotency_key_invalid'), 400);
        }

        $fingerprint = $this->fingerprint($request);

        $existing = IdempotencyKey::where('user_id', $user->id)
            ->where('key', $key)
            ->first();

        if ($existing && !$existing->isExpired()) {
            if ($existing->request_hash !== $fingerprint) {
                return $this->error(__('messages.idempotency_key_mismatch'), 422);
            }

            if ($existing->isPlaceholder()) {
                return $this->error(__('messages.idempotency_key_in_progress'), 409);
            }

            return response($existing->response_body, $existing->response_status)
                ->header('Content-Type', 'application/json')
                ->header('Idempotent-Replayed', 'true');
        }

        if ($existing && $existing->isExpired()) {
            $existing->delete();
        }

        try {
            $placeholder = IdempotencyKey::create([
                'key'             => $key,
                'user_id'         => $user->id,
                'method'          => $request->method(),
                'path'            => $request->path(),
                'request_hash'    => $fingerprint,
                'response_status' => IdempotencyKey::PLACEHOLDER_STATUS,
                'response_body'   => null,
                'expires_at'      => now()->addMinutes(IdempotencyKey::PLACEHOLDER_TTL_MINUTES),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->error(__('messages.idempotency_key_in_progress'), 409);
        }

        try {
            /** @var SymfonyResponse $response */
            $response = $next($request);
        } catch (Throwable $e) {
            $placeholder->delete();
            throw $e;
        }

        $this->persistResult($placeholder, $response);

        return $response;
    }

    /**
     * Only cache successful responses (2xx). Failed ones delete the placeholder
     * so the client can retry with the same idempotency key.
     */
    private function persistResult(IdempotencyKey $placeholder, SymfonyResponse $response): void
    {
        $status = $response->getStatusCode();

        if ($status >= 200 && $status < 300) {
            try {
                $placeholder->update([
                    'response_status' => $status,
                    'response_body'   => $response->getContent(),
                    'expires_at'      => now()->addHours(IdempotencyKey::CACHE_TTL_HOURS),
                ]);
            } catch (Throwable $e) {
                Log::warning('Failed to persist idempotency result', [
                    'key'   => $placeholder->key,
                    'error' => $e->getMessage(),
                ]);
            }

            return;
        }

        $placeholder->delete();
    }

    private function fingerprint(Request $request): string
    {
        return hash(
            'sha256',
            $request->method() . '|' . $request->path() . '|' . $request->getContent(),
        );
    }
}
