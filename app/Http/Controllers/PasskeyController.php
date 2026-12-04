<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laragear\WebAuthn\Http\Requests\AssertedRequest;
use Laragear\WebAuthn\Http\Requests\AssertionRequest;
use Laragear\WebAuthn\Http\Requests\AttestationRequest;
use Laragear\WebAuthn\Http\Requests\AttestedRequest;

class PasskeyController extends Controller
{
    // ---- Sign in (guest) ----

    // No credentials given: a discoverable ("usernameless") challenge.
    public function loginOptions(AssertionRequest $request): Responsable
    {
        return $request->toVerify();
    }

    public function login(AssertedRequest $request): JsonResponse
    {
        $user = $request->login();

        if (! $user) {
            throw ValidationException::withMessages([
                'passkey' => __('auth.failed'),
            ]);
        }

        return response()->json($user->append('permissions'));
    }

    // ---- Manage the signed-in user's passkeys ----

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->webAuthnCredentials()->whereEnabled()->latest()->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'alias' => $c->alias,
                    'created_at' => $c->created_at,
                    'updated_at' => $c->updated_at,
                ]),
        );
    }

    // Discoverable credential: required so the sign-in works without typing the e-mail.
    public function registerOptions(AttestationRequest $request): Responsable
    {
        return $request->userless()->toCreate();
    }

    public function register(AttestedRequest $request): JsonResponse
    {
        $alias = trim($request->string('alias')->limit(60, '')->toString());

        $request->save(['alias' => $alias !== '' ? $alias : null]);

        return response()->json(status: 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->webAuthnCredentials()->whereKey($id)->firstOrFail()->delete();

        return response()->json(status: 204);
    }
}
