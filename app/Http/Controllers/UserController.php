<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AdvancedFilter;
use App\Services\LikeSearch;
use App\Services\SessionRevoker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
                ->with('roles:id,name')
                ->orderBy($params['sort_by'] ?? 'name', $request->boolean('descending') ? 'desc' : 'asc')
                ->orderBy('id')
                ->offset($params['offset'] ?? 0)
                ->limit($params['limit'] ?? 50)
                ->get(),
        ]);
    }

    /**
     * The roles the current user may hand out: admins any, everyone else only the roles they
     * hold themselves. Open to anyone who can create or edit users.
     */
    public function assignableRoles(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless($actor->hasPermission('users.store') || $actor->hasPermission('users.update'), 403);

        $roles = $actor->is_admin ? Role::query() : $actor->roles();

        return response()->json($roles->orderBy('name')->get(['roles.id', 'roles.name']));
    }

    public function store(UserRequest $request): JsonResponse
    {
        $actor = $request->user();
        $this->ensureMayChangeAdminFlag($actor, $request, false);

        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->is_admin = $actor->is_admin && $request->boolean('is_admin');

        DB::transaction(function () use ($user, $actor, $request) {
            $user->save();
            $this->assignRoles($actor, $user, $request);
        });

        return response()->json($user->load('roles:id,name'), 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        $actor = $request->user();
        $this->ensureMayChangeAdminFlag($actor, $request, $user->is_admin);

        if ($user->is($actor) && $request->has('is_admin') && ! $request->boolean('is_admin')) {
            throw ValidationException::withMessages([
                'is_admin' => 'Você não pode remover seu próprio acesso de administrador.',
            ]);
        }

        $user->fill(array_filter(
            $request->safe()->only(['name', 'email', 'password']),
            fn ($value) => $value !== null && $value !== '',
        ));

        if ($actor->is_admin && $request->has('is_admin')) {
            $user->is_admin = $request->boolean('is_admin');
        }

        DB::transaction(function () use ($user, $actor, $request) {
            $user->save();
            $this->assignRoles($actor, $user, $request);

            if ($request->filled('password')) {
                SessionRevoker::revokeAll($user);
            }
        });

        return response()->json($user->load('roles:id,name'));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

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

    /** Only admins decide who is an admin; anyone else sending a different value is refused. */
    private function ensureMayChangeAdminFlag(User $actor, UserRequest $request, bool $current): void
    {
        if (! $actor->is_admin && $request->has('is_admin') && $request->boolean('is_admin') !== $current) {
            throw ValidationException::withMessages([
                'is_admin' => 'Apenas administradores podem alterar este campo.',
            ]);
        }
    }

    /**
     * Applies `role_ids`. Admins replace the user's roles. Anyone else may only hand out roles
     * they hold: the user's other roles are left exactly as they were.
     */
    private function assignRoles(User $actor, User $target, UserRequest $request): void
    {
        if (! $request->has('role_ids')) {
            return;
        }

        $requested = collect($request->input('role_ids'))->map(fn ($id) => (int) $id)->unique();

        if ($actor->is_admin) {
            $target->roles()->sync($requested->all());
        } else {
            $own = $actor->roles()->pluck('roles.id');

            if ($requested->diff($own)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'role_ids' => 'Você só pode atribuir cargos que você possui.',
                ]);
            }

            $untouchable = $target->roles()->pluck('roles.id')->diff($own);
            $target->roles()->sync($untouchable->merge($requested)->unique()->all());
        }

        $target->forgetPermissionCache();
    }
}
