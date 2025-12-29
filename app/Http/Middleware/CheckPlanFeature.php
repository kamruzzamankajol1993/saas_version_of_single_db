<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPlanFeature
{
    public function handle(Request $request, Closure $next, $featureCode)
    {
        // 1. If Super Admin (Central App), allow
        if (!function_exists('tenant') || !tenant('id')) {
            return $next($request);
        }

        // 2. Check Feature
        if (!has_plan_feature($featureCode)) {
            abort(403, "Your current subscription plan does not include the {$featureCode} feature. Please upgrade.");
        }

        return $next($request);
    }
}