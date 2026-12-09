<?php

namespace App\Services;

use App\Models\Redirect;
use App\Support\UrlNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds the active redirect for an unmatched public URL (22 §7.4 "Saat request masuk").
 * Looks up the hash of path+query, then the path alone, then the path with the trailing slash toggled
 * (web servers may add/strip it before Laravel sees the request), and verifies the normalised form before using it.
 */
class RedirectResolver
{
    public function resolve(Request $request): ?Redirect
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return null;
        }

        $path = $request->getPathInfo();
        $query = (string) $request->server('QUERY_STRING');
        $toggledSlash = str_ends_with($path, '/') ? rtrim($path, '/') : $path.'/';

        $candidates = array_values(array_unique(array_filter([
            $query !== '' ? $path.'?'.$query : null,
            $path,
            $toggledSlash !== '' && $toggledSlash !== '/' ? $toggledSlash : null,
        ])));

        foreach ($candidates as $candidate) {
            $redirect = Redirect::query()
                ->where('old_url_hash', UrlNormalizer::hash($candidate))
                ->where('method', 'GET')
                ->where('is_active', true)
                ->first();

            if ($redirect !== null && UrlNormalizer::normalize($redirect->old_url) === UrlNormalizer::normalize($candidate)) {
                return $redirect;
            }
        }

        return null;
    }

    /**
     * The response for a matched redirect (counting the hit), or null to let the 404 stand.
     */
    public function respond(Request $request): ?Response
    {
        $redirect = $this->resolve($request);
        if ($redirect === null) {
            return null;
        }

        $this->recordHit($redirect);

        if ($redirect->status_code === 410) {
            return response()->view('errors.410', [], 410);
        }

        return redirect()->to($redirect->new_url, $redirect->status_code);
    }

    /**
     * Counts a hit without touching updated_at (22: raw increment, Eloquent timestamps unaffected).
     */
    public function recordHit(Redirect $redirect): void
    {
        DB::table('redirects')->where('id', $redirect->id)->increment('hit_count');
    }
}
