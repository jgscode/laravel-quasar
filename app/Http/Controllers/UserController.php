<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AdvancedFilter;
use App\Services\LikeSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /** Text and integer columns matched by the list search. */
    private const SEARCHABLE_COLUMNS = ['id', 'name', 'email'];

    /** Columns the advanced filter may use, with their type. */
    private const FILTER_FIELDS = [
        'id' => 'number',
        'name' => 'text',
        'email' => 'text',
        'is_admin' => 'boolean',
        'created_at' => 'date',
        'updated_at' => 'date',
    ];

    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'filter' => ['nullable', 'json', 'max:20000'],
            'sort_by' => ['nullable', 'in:id,name,email,is_admin,created_at,updated_at'],
            'descending' => ['nullable', 'boolean'],
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = User::query()
            ->when(
                $params['search'] ?? null,
                fn ($query, string $search) => LikeSearch::apply($query, $search, self::SEARCHABLE_COLUMNS),
            )
            ->when(
                $params['filter'] ?? null,
                fn ($query, string $filter) => AdvancedFilter::apply($query, json_decode($filter, true), self::FILTER_FIELDS),
            );

        // Offset window (not pages): the virtual-scroll table asks for arbitrary row ranges.
        return response()->json([
            'total' => $query->count(),
            'overall' => User::count(),
            'data' => $query
                ->orderBy($params['sort_by'] ?? 'name', $request->boolean('descending') ? 'desc' : 'asc')
                ->orderBy('id')
                ->offset($params['offset'] ?? 0)
                ->limit($params['limit'] ?? 50)
                ->get(),
        ]);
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
