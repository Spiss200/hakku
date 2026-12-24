<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class InvalidTransitionException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $from = '',
        public readonly string $to = '',
    ) {
        parent::__construct($message, 422);
    }

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'from' => $this->from,
                'to' => $this->to,
            ], 422);
        }

        return response(
            view('errors.422', ['message' => $this->getMessage()]),
            422
        );
    }
}
