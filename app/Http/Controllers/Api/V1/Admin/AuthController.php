<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Auth\IssueAdminApiTokenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(protected IssueAdminApiTokenAction $issueAdminApiTokenAction)
    {
    }

    public function login(AdminLoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->input('email'))->where('is_admin', true)->first();

        if ($user === null || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json([
                'message' => 'Yönetici giriş bilgileri hatalı.',
            ], 401);
        }

        $token = $this->issueAdminApiTokenAction->handle(
            $user,
            $this->resolveTokenName($request),
            $request->integer('days') ?: null,
        );

        return response()->json($this->authPayload($user, $token['plain_text_token'], $token['api_token']));
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $apiToken = $request->attributes->get('apiToken');

        if ($apiToken instanceof ApiToken) {
            $apiToken->delete();
        }

        return response()->json([
            'message' => 'Çıkış yapıldı.',
        ]);
    }

    private function authPayload(User $user, string $plainTextToken, ApiToken $apiToken): array
    {
        return [
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $apiToken->expires_at?->toIso8601String(),
            'user' => $this->userPayload($user),
        ];
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => (bool) $user->is_admin,
        ];
    }

    private function resolveTokenName(Request $request): string
    {
        $tokenName = $request->input('token_name', $request->input('device_name', 'frontend'));

        return is_string($tokenName) && filled($tokenName) ? $tokenName : 'yonetim-paneli';
    }
}
