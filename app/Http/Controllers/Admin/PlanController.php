<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Feature;
use App\Models\PlanFeature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    /**
     * Helper to load data needed for forms
     */
    private function getPlanData()
    {
        try {
            return [
                'features' => Feature::all(),
            ];
        } catch (\Exception $e) {
            Log::error('Error in getPlanData: ' . $e->getMessage());
            throw $e;
        }
    }

    public function index()
    {
        try {
            // We don't fetch plans here anymore, the AJAX call will do it.
            return view('admin.plan.index');
        } catch (\Exception $e) {
            Log::error('Error loading plan index: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load plan page.');
        }
    }

    /**
     * AJAX Data Source for the Table
     */
    public function data(Request $request)
    {
        try {
            $query = Plan::with('planFeatures'); // Eager load for feature counting

            // --- Filters ---
            if ($request->filled('name')) {
                $query->where('name', 'like', '%' . $request->name . '%');
            }

            if ($request->filled('status')) {
                // If you add a status filter dropdown later
                $query->where('is_active', $request->status);
            }

            // --- Sorting ---
            $sort = $request->get('sort', 'id');
            $direction = $request->get('direction', 'desc');
            
            // Allow sorting by specific columns
            if (in_array($sort, ['id', 'name', 'price', 'duration_days', 'is_active', 'created_at'])) {
                $query->orderBy($sort, $direction);
            } else {
                $query->orderBy('id', 'desc');
            }

            $plans = $query->paginate(10);

            return response()->json([
                'data' => $plans->items(),
                'total' => $plans->total(),
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching plan data: ' . $e->getMessage());
            return response()->json(['error' => 'Could not fetch plan data.'], 500);
        }
    }

    public function create()
    {
        try {
            return view('admin.plan.create', $this->getPlanData());
        } catch (\Exception $e) {
            Log::error('Error loading create plan page: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load create page.');
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'duration_days' => 'required|integer|min:1',
                'description' => 'nullable|string',
                'features' => 'nullable|array',
            ]);

            DB::transaction(function () use ($request) {
                $plan = Plan::create([
                    'name' => $request->name,
                    'slug' => Str::slug($request->name),
                    'price' => $request->price,
                    'duration_days' => $request->duration_days,
                    'description' => $request->description,
                    'is_active' => $request->has('is_active') ? 1 : 0,
                    'is_popular' => $request->has('is_popular') ? 1 : 0,
                ]);

                if ($request->has('features')) {
                    foreach ($request->features as $featureId => $value) {
                        if ($value !== null && $value !== '') {
                            PlanFeature::create([
                                'plan_id' => $plan->id,
                                'feature_id' => $featureId,
                                'value' => $value,
                            ]);
                        }
                    }
                }
            });

            return redirect()->route('plan.index')->with('success', 'Plan created successfully.');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Error storing plan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong while saving the plan.')->withInput();
        }
    }

    public function edit(Plan $plan)
    {
        try {
            $data = $this->getPlanData();
            $data['plan'] = $plan;
            $data['assignedFeatures'] = $plan->planFeatures->pluck('value', 'feature_id')->toArray();
            return view('admin.plan.edit', $data);
        } catch (\Exception $e) {
            Log::error('Error loading edit plan page: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load edit page.');
        }
    }

    public function update(Request $request, Plan $plan)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'duration_days' => 'required|integer|min:1',
                'features' => 'nullable|array',
            ]);

            DB::transaction(function () use ($request, $plan) {
                $plan->update([
                    'name' => $request->name,
                    'price' => $request->price,
                    'duration_days' => $request->duration_days,
                    'description' => $request->description,
                    'is_active' => $request->has('is_active') ? 1 : 0,
                    'is_popular' => $request->has('is_popular') ? 1 : 0,
                ]);

                $plan->planFeatures()->delete();

                if ($request->has('features')) {
                    foreach ($request->features as $featureId => $value) {
                        if ($value !== null && $value !== '') {
                            PlanFeature::create([
                                'plan_id' => $plan->id,
                                'feature_id' => $featureId,
                                'value' => $value,
                            ]);
                        }
                    }
                }
            });

            return redirect()->route('plan.index')->with('success', 'Plan updated successfully.');

        } catch (\Exception $e) {
            Log::error('Error updating plan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong.')->withInput();
        }
    }

    public function destroy(Request $request)
    {
        try {
            $id = $request->id;
            $plan = Plan::find($id);

            if (!$plan) {
                return response()->json(['message' => 'Plan not found.'], 404);
            }

            DB::transaction(function () use ($plan) {
                $plan->planFeatures()->delete();
                $plan->delete();
            });

            return response()->json(['message' => 'Plan deleted successfully.']);

        } catch (\Exception $e) {
            Log::error('Error deleting plan: ' . $e->getMessage());
            return response()->json(['error' => 'Could not delete the plan.'], 500);
        }
    }

    // Bulk Status Update (Optional, matching your product logic)
    public function bulkStatusUpdate(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'integer|exists:plans,id',
                'status' => 'required|boolean',
            ]);

            Plan::whereIn('id', $request->input('ids'))->update(['is_active' => $request->input('status')]);

            return response()->json(['message' => 'Plan statuses updated successfully.']);

        } catch (\Exception $e) {
            Log::error('Error in bulk status update: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred.'], 500);
        }
    }
}