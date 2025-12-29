<?php

use App\Models\Feature;

if (!function_exists('has_plan_feature')) {
    /**
     * Check if the current Tenant's Plan includes a specific feature.
     *
     * @param string $featureCode The code column from 'features' table (e.g. 'module_accounting')
     * @return bool
     */
    function has_plan_feature($featureCode)
    {
        // 1. If we are Super Admin (Central Domain) - Show Everything
        // The 'tenant()' helper returns null if we are on the main domain
        if (!function_exists('tenant') || !tenant('id')) {
            return true;
        }

        // 2. Get Current Tenant
        $tenant = tenant();

        // 3. Get Subscription & Plan
        // We use optional() to prevent crash if subscription is missing
        $plan = optional($tenant->subscription)->plan;

        if (!$plan) {
            return false; // No plan = No features
        }

        // 4. Check the Feature Value in the Pivot Table
        // Assuming your 'features' table has a 'code' column like 'module_accounting'
        // And 'plan_features' has a 'value' column like 'true'/'false'
        
        $value = $plan->getFeatureValue($featureCode);

        // Return true only if value is explicitly 'true'
        return $value === 'true';
    }
}