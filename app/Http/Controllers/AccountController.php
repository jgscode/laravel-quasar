<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SessionRevoker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($data);

        return response()->json($request->user());
    }

    public function updateEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user())],
            'current_password' => ['required', 'current_password'],
        ]);

        $request->user()->update(['email' => $data['email']]);

        return response()->json($request->user());
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'logout_other_sessions' => ['required', 'boolean'],
        ]);

        $request->user()->update(['password' => $data['password']]);

        if ($request->boolean('logout_other_sessions')) {
            SessionRevoker::revokeAll($request->user());
        } else {
            // Laravel drops every "remember me" cookie when the password changes: renew this one.
            SessionRevoker::forgetRememberedDevices($request->user());
        }

        return response()->json(status: 204);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'font_family' => ['required', Rule::in(['default', 'roboto-condensed', 'segoe-ui'])],
            'text_case' => ['required', Rule::in(['normal', 'uppercase', 'lowercase', 'capitalize'])],
            'font_size' => ['required', Rule::in(['xs', 'sm', 'md', 'lg', 'xl'])],
            'theme' => ['sometimes', Rule::in(['auto', 'light', 'black', 'blue', 'pale', 'code'])],
            'reduced_effects' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $user->update(['settings' => [...($user->settings ?? []), ...$data]]);

        return response()->json($user);
    }

    /** Remembers which columns the user shows in a given resource's table. */
    public function updateColumns(Request $request): JsonResponse
    {
        $data = $request->validate([
            'resource' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/'],
            'columns' => ['present', 'array', 'max:50'],
            'columns.*' => ['string', 'max:50'],
        ]);

        $user = $request->user();
        $settings = $user->settings ?? [];
        $settings['columns'][$data['resource']] = array_values(array_unique($data['columns']));
        $user->update(['settings' => $settings]);

        return response()->json($user);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $user = $request->user();

        // Never leave the app without an administrator.
        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            throw ValidationException::withMessages([
                'current_password' => 'Você é o único administrador e não pode excluir a própria conta.',
            ]);
        }

        // Log out first: it rotates the remember token with save(), which
        // would re-insert the user if it ran after delete().
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return response()->json(status: 204);
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->session()->getId();

        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($session) => [
                'id' => $session->id,
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_active_at' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
                'is_current' => $session->id === $current,
            ]);

        return response()->json($sessions);
    }

    public function revokeSession(Request $request, string $id): JsonResponse
    {
        SessionRevoker::revoke($request->user(), $id);

        return response()->json(status: 204);
    }

    public function revokeOtherSessions(Request $request): JsonResponse
    {
        SessionRevoker::revokeAll($request->user());

        return response()->json(status: 204);
    }
}
