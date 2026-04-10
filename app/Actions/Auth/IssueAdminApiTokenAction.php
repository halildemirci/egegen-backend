<?php

namespace App\Actions\Auth;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class IssueAdminApiTokenAction
{
    public function handle(User $user, string $tokenName = 'frontend', ?int $days = null): array
    {
        if (! $user->is_admin) {
            throw new InvalidArgumentException('Only admin users can receive admin api tokens.');
        }

        $plainTextToken = Str::random(80);
        $expiresAt = now()->addDays($days ?? (int) config('admin.api_tokens.default_expiration_days'));

        $apiToken = $user->apiTokens()->create([
            'name' => $tokenName,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
        ]);

        return [
            'plain_text_token' => $plainTextToken,
            'api_token' => $apiToken,
            'expires_at' => $expiresAt,
        ];
    }
}
