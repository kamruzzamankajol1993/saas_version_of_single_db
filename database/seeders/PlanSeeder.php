<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;
use App\Models\Feature;
use App\Models\PlanFeature;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    public function run()
    {
        // 1. Create Features
        $features = [
            ['name' => 'Max Products', 'code' => 'max_products', 'type' => 'limit'],
            ['name' => 'Max Staff Users', 'code' => 'max_users', 'type' => 'limit'],
            ['name' => 'Storage Limit (MB)', 'code' => 'max_storage', 'type' => 'limit'],
            ['name' => 'HR Module Access', 'code' => 'module_hr', 'type' => 'feature'],
            ['name' => 'Accounting Module', 'code' => 'module_accounting', 'type' => 'feature'],
            ['name' => 'POS System', 'code' => 'module_pos', 'type' => 'feature'],
            ['name' => 'Supplier Management', 'code' => 'module_supplier', 'type' => 'feature'],
        ];

        foreach ($features as $f) {
            Feature::firstOrCreate(['code' => $f['code']], $f);
        }

        // 2. Define Plans with their specific feature values
        $plans = [
            [
                'name' => 'Starter Plan',
                'slug' => 'starter',
                'price' => 10.00,
                'duration_days' => 30,
                'description' => 'Best for small pharmacies starting out.',
                'is_active' => 1,
                
                'features' => [
                    'max_products' => '500',
                    'max_users' => '2',
                    'max_storage' => '500', // 500 MB
                    'module_hr' => 'false',
                    'module_accounting' => 'false',
                    'module_pos' => 'true',
                    'module_supplier' => 'true',
                ]
            ],
            [
                'name' => 'Professional Plan',
                'slug' => 'professional',
                'price' => 30.00,
                'duration_days' => 30,
                'description' => 'For growing businesses needing more inventory.',
                'is_active' => 1,
             
                'features' => [
                    'max_products' => '2000',
                    'max_users' => '5',
                    'max_storage' => '2000', // 2 GB
                    'module_hr' => 'false',
                    'module_accounting' => 'false',
                    'module_pos' => 'true',
                    'module_supplier' => 'true',
                ]
            ],
            [
                'name' => 'Business Plan',
                'slug' => 'business',
                'price' => 50.00,
                'duration_days' => 30,
                'description' => 'Complete solution with HR management.',
                'is_active' => 1,
                
                'features' => [
                    'max_products' => '10000',
                    'max_users' => '15',
                    'max_storage' => '10000', // 10 GB
                    'module_hr' => 'true',
                    'module_accounting' => 'false',
                    'module_pos' => 'true',
                    'module_supplier' => 'true',
                ]
            ],
            [
                'name' => 'Enterprise Plan',
                'slug' => 'enterprise',
                'price' => 100.00,
                'duration_days' => 30,
                'description' => 'Unlimited possibilities with full Accounting.',
                'is_active' => 1,
                
                'features' => [
                    'max_products' => '-1', // -1 usually denotes Unlimited
                    'max_users' => '-1',
                    'max_storage' => '-1', 
                    'module_hr' => 'true',
                    'module_accounting' => 'true',
                    'module_pos' => 'true',
                    'module_supplier' => 'true',
                ]
            ],
        ];

        // 3. Insert Plans and Attach Features
        foreach ($plans as $planData) {
            $featuresData = $planData['features'];
            unset($planData['features']); // Separate plan data from feature data

            $plan = Plan::firstOrCreate(['slug' => $planData['slug']], $planData);

            // Attach features to the plan
            foreach ($featuresData as $code => $value) {
                $feature = Feature::where('code', $code)->first();
                if ($feature) {
                    PlanFeature::updateOrCreate(
                        ['plan_id' => $plan->id, 'feature_id' => $feature->id],
                        ['value' => $value]
                    );
                }
            }
        }
    }
}