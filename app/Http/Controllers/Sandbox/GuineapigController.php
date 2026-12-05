<?php

namespace App\Http\Controllers\Sandbox;

use App\Http\Controllers\Controller;
use App\Models\Guineapig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RBAC test subject: a plain CRUD whose five routes are protected by the `rbac` middleware.
 * Registered only in the local and testing environments (routes/sandbox.php).
 */
class GuineapigController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Guineapig::query()->orderBy('name')->get());
    }

    public function show(Guineapig $guineapig): JsonResponse
    {
        return response()->json($guineapig);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(Guineapig::create($this->validated($request)), 201);
    }

    public function update(Request $request, Guineapig $guineapig): JsonResponse
    {
        $guineapig->update($this->validated($request));

        return response()->json($guineapig);
    }

    public function destroy(Guineapig $guineapig): JsonResponse
    {
        $guineapig->delete();

        return response()->json(status: 204);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
