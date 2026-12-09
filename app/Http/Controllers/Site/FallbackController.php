<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unmatched URLs become a 404; the exception handler then tries the redirect table (D92),
 * the same path every other public 404 takes.
 */
class FallbackController extends Controller
{
    public function __invoke(): Response
    {
        abort(404);
    }
}
