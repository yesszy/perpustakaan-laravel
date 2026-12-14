<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class StrictVerifyCsrfToken extends PreventRequestForgery
{
    /**
     * Wajibkan validasi token CSRF meskipun request berasal dari same-origin.
     */
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}
