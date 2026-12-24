<?php

namespace App\Http\Middleware;

use App\Services\OpeningStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRestaurantIsOpen
{
    public function __construct(private OpeningStatusService $openingStatus) {}

    public function handle(Request $request, Closure $next): Response
    {
        $status = $this->openingStatus->statusAt();

        if (! $status['is_open']) {
            return redirect()->route('menu')->withErrors([
                'opening' => 'Bestellen kan nu niet. '.$status['label'].'.',
            ]);
        }

        return $next($request);
    }
}
