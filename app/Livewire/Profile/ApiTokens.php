<?php

namespace App\Livewire\Profile;

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('API Tokens')]
class ApiTokens extends Component
{
    public string $name = '';

    public ?string $plainTextToken = null;

    public string $statusMessage = '';

    public string $errorMessage = '';

    /**
     * Authorize access to the personal API tokens screen.
     */
    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);
    }

    /**
     * Create a new Sanctum personal access token for the current user.
     */
    public function createToken(): void
    {
        $this->plainTextToken = null;
        $this->statusMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $newToken = $user->createToken($validated['name']);
        $this->plainTextToken = $newToken->plainTextToken;
        $this->name = '';
        $this->statusMessage = 'Token created. Copy it now because it will not be shown again.';
    }

    /**
     * Clear the one-time plaintext token value from component state.
     */
    public function dismissToken(): void
    {
        $this->plainTextToken = null;
        $this->statusMessage = '';
    }

    /**
     * Revoke a personal access token owned by the current user.
     */
    public function revoke(int $tokenId): void
    {
        $this->plainTextToken = null;
        $this->statusMessage = '';
        $this->errorMessage = '';

        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $deleted = $user->tokens()->whereKey($tokenId)->delete();

        if ($deleted === 0) {
            $this->errorMessage = 'Token not found or already revoked.';

            return;
        }

        $this->statusMessage = 'Token revoked.';
    }

    /**
     * Render the user's personal API tokens list and creation form.
     */
    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');

        $tokens = $user->tokens()
            ->select(['id', 'name', 'last_used_at', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('livewire.profile.api-tokens', [
            'tokens' => $tokens,
            'timezone' => (string) $timezone,
        ]);
    }
}
