<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort_by' => ['nullable', 'in:id,name,email,is_admin,created_at,updated_at'],
            'descending' => ['nullable', 'boolean'],
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = User::query()
            ->when($params['search'] ?? null, function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    foreach ($this->searchableColumns() as $column) {
                        $q->orWhere($column, 'like', "%{$search}%");
                    }
                });
            });

        // Offset window (not pages): the virtual-scroll table asks for arbitrary row ranges.
        return response()->json([
            'total' => $query->count(),
            'data' => $query
                ->orderBy($params['sort_by'] ?? 'name', $request->boolean('descending') ? 'desc' : 'asc')
                ->orderBy('id')
                ->offset($params['offset'] ?? 0)
                ->limit($params['limit'] ?? 50)
                ->get(),
        ]);
    }

    /**
     * Every column of the table that the model does not hide.
     *
     * @return list<string>
     */
    private function searchableColumns(): array
    {
        $user = new User;

        return array_values(array_diff(Schema::getColumnListing($user->getTable()), $user->getHidden()));
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->is_admin = $request->boolean('is_admin');
        $user->save();

        return response()->json($user, 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        if ($user->is($request->user()) && $request->has('is_admin') && ! $request->boolean('is_admin')) {
            throw ValidationException::withMessages([
                'is_admin' => 'Você não pode remover seu próprio acesso de administrador.',
            ]);
        }

        $user->fill(array_filter(
            $request->safe()->only(['name', 'email', 'password']),
            fn ($value) => $value !== null && $value !== '',
        ));

        if ($request->has('is_admin')) {
            $user->is_admin = $request->boolean('is_admin');
        }

        $user->save();

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'user' => 'Você não pode excluir a sua própria conta.',
            ]);
        }

        DB::transaction(function () use ($user) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return response()->json(status: 204);
    }
}
