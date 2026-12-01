<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * A domain error with a stable, machine-readable code, e.g.
 * `throw new ApiException('machine_already_activated', 'This machine is already activated.')`.
 *
 * Under api/* it renders as `{"message": ..., "code": ...}` with its status (409 by default).
 * Codes are part of the public API contract: never rename one once shipped.
 */
class ApiException extends HttpException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        int $status = 409,
        ?Throwable $previous = null,
    ) {
        parent::__construct($status, $message, $previous);
    }

    /**
     * Render the exception as the API error body; outside api/* fall back to default rendering.
     */
    public function render(Request $request): JsonResponse|false
    {
        if (! $request->is('api/*')) {
            return false;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
        ], $this->getStatusCode());
    }
}
