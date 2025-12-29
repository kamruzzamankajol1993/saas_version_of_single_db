<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FeatureController extends Controller
{
    public function index()
    {
        try {
            return view('admin.feature.index');
        } catch (\Exception $e) {
            Log::error('Error loading feature index: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load features page.');
        }
    }

    /**
     * AJAX Data Source for the Table
     */
    public function data(Request $request)
    {
        try {
            $query = Feature::query();

            // --- Filters ---
            if ($request->filled('name')) {
                $query->where('name', 'like', '%' . $request->name . '%');
            }
            if ($request->filled('code')) {
                $query->where('code', 'like', '%' . $request->code . '%');
            }

            // --- Sorting ---
            $sort = $request->get('sort', 'id');
            $direction = $request->get('direction', 'desc');
            
            if (in_array($sort, ['id', 'name', 'code', 'type', 'created_at'])) {
                $query->orderBy($sort, $direction);
            } else {
                $query->orderBy('id', 'desc');
            }

            $features = $query->paginate(10);

            return response()->json([
                'data' => $features->items(),
                'total' => $features->total(),
                'current_page' => $features->currentPage(),
                'last_page' => $features->lastPage(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching feature data: ' . $e->getMessage());
            return response()->json(['error' => 'Could not fetch feature data.'], 500);
        }
    }

    public function create()
    {
        try {
            return view('admin.feature.create');
        } catch (\Exception $e) {
            Log::error('Error loading create feature page: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load create page.');
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:features,code',
                'type' => 'required|in:limit,feature', // limit = number, feature = yes/no
            ]);

            Feature::create([
                'name' => $request->name,
                'code' => $request->code, // e.g. max_users, has_hr_module
                'type' => $request->type,
            ]);

            return redirect()->route('feature.index')->with('success', 'Feature created successfully.');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Error storing feature: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong while saving the feature.')->withInput();
        }
    }

    public function edit(Feature $feature)
    {
        try {
            return view('admin.feature.edit', compact('feature'));
        } catch (\Exception $e) {
            Log::error('Error loading edit feature page: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not load edit page.');
        }
    }

    public function update(Request $request, Feature $feature)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:features,code,' . $feature->id,
                'type' => 'required|in:limit,feature',
            ]);

            $feature->update([
                'name' => $request->name,
                'code' => $request->code,
                'type' => $request->type,
            ]);

            return redirect()->route('feature.index')->with('success', 'Feature updated successfully.');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Error updating feature: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong.')->withInput();
        }
    }

    public function destroy(Request $request)
    {
        try {
            $id = $request->id;
            $feature = Feature::find($id);

            if (!$feature) {
                return response()->json(['message' => 'Feature not found.'], 404);
            }

            // Optional: Check if used in plans before deleting
            if ($feature->plans()->exists()) {
                 return response()->json(['message' => 'Cannot delete feature because it is used in active plans.'], 400);
            }

            $feature->delete();

            return response()->json(['message' => 'Feature deleted successfully.']);

        } catch (\Exception $e) {
            Log::error('Error deleting feature: ' . $e->getMessage());
            return response()->json(['error' => 'Could not delete the feature.'], 500);
        }
    }
}