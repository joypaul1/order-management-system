<?php

namespace App\Modules\Shared\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A valid request that the current state does not allow (stock, order status). Rendered as 409. */
class BusinessRuleException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
