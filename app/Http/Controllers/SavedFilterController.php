<?php

namespace App\Http\Controllers;

use App\Services\AdvancedFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Per-user saved advanced filters, shared by every resource through `resource`. */
class SavedFilterController extends Controller
{
    private const RESOURCE_RULES = ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'];

    public function index(Request $request): JsonResponse
    {
        $resource = $request->validate(['resource' => self::RESOURCE_RULES])['resource'];

        return response()->json(
            $request->user()->savedFilters()->where('resource', $resource)->orderBy('name')->get(['id', 'name', 'definition']),
        );
    }

    /** Saving under an existing name replaces that filter. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'resource' => self::RESOURCE_RULES,
            'name' => ['required', 'string', 'max:100'],
            'definition' => ['required', 'array'],
        ]);

        AdvancedFilter::validate($data['definition']);

        $filter = $request->user()->savedFilters()->updateOrCreate(
            ['resource' => $data['resource'], 'name' => $data['name']],
            ['definition' => $data['definition']],
        );

        return response()->json($filter->only(['id', 'name', 'definition']));
    }

    public function destroy(Request $request, int $filter): JsonResponse
    {
        $request->user()->savedFilters()->findOrFail($filter)->delete();

        return response()->json(status: 204);
    }
}
