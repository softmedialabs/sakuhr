<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">API Tokens</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Create personal access tokens for the read-only <code class="font-mono text-xs text-base-content">/api/v1</code> endpoints. Tokens inherit your current role visibility and stop working immediately if your account is deactivated.
        </p>
    </div>

    @if ($plainTextToken !== null)
        <section aria-labelledby="new-token-heading" role="status" class="rounded-box border border-primary/30 bg-teal-soft p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="new-token-heading" class="text-sm font-semibold text-secondary">Copy your new API token</h2>
                    <p class="mt-1 text-xs font-medium text-amber-text">
                        Store this value securely now. For security, it will never be displayed again after you leave or take another action.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="dismissToken"
                    class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                >
                    Dismiss
                </button>
            </div>

            <div
                class="mt-4"
                x-data="{
                    copied: false,
                    copyFailed: false,
                    resetTimer: null,
                    markCopied() {
                        this.copied = true;
                        this.copyFailed = false;
                        clearTimeout(this.resetTimer);
                        this.resetTimer = setTimeout(() => {
                            this.copied = false;
                        }, 2000);
                    },
                    markFailed() {
                        this.copied = false;
                        this.copyFailed = true;
                        clearTimeout(this.resetTimer);
                        this.resetTimer = setTimeout(() => {
                            this.copyFailed = false;
                        }, 3000);
                    },
                    copyToken() {
                        const input = this.$refs.tokenInput;
                        if (!input) {
                            return;
                        }

                        input.select();
                        input.setSelectionRange(0, input.value.length);

                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(input.value)
                                .then(() => this.markCopied())
                                .catch(() => {
                                    try {
                                        if (document.execCommand('copy')) {
                                            this.markCopied();
                                        } else {
                                            this.markFailed();
                                        }
                                    } catch (e) {
                                        this.markFailed();
                                    }
                                });

                            return;
                        }

                        try {
                            if (document.execCommand('copy')) {
                                this.markCopied();
                            } else {
                                this.markFailed();
                            }
                        } catch (e) {
                            this.markFailed();
                        }
                    }
                }"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="created-token-value" class="sr-only">Created API token</label>
                    <input
                        id="created-token-value"
                        x-ref="tokenInput"
                        type="text"
                        readonly
                        value="{{ $plainTextToken }}"
                        class="input input-bordered min-h-11 flex-1 bg-base-100 font-mono text-xs text-base-content"
                    >
                    <button
                        type="button"
                        x-on:click="copyToken()"
                        x-text="copied ? 'Copied' : 'Copy token'"
                        class="btn btn-primary min-h-11 shrink-0"
                    >
                        Copy token
                    </button>
                </div>

                <p class="mt-2 min-h-4 text-xs font-medium text-secondary" aria-live="polite">
                    <span x-show="copied" x-cloak>Token copied to clipboard.</span>
                    <span x-show="copyFailed" x-cloak class="text-status-absent">Could not copy automatically. Select the token and copy it manually.</span>
                </p>
            </div>
        </section>
    @elseif ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="alert border border-status-absent/25 bg-status-absent-bg text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="createToken" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-base font-semibold text-base-content">Create token</h2>
        </div>

        <div class="p-5 sm:p-6">
            <label for="token-name" class="block text-sm font-medium text-base-content">Token name</label>
            <input
                id="token-name"
                type="text"
                wire:model="name"
                maxlength="80"
                required
                placeholder="Payroll BI sync"
                class="input input-bordered mt-1.5 min-h-11 w-full max-w-md bg-surface-subtle @error('name') input-error @enderror"
            >
            <p class="mt-1.5 text-xs text-ink-muted">Use a descriptive label so you can identify and revoke this integration later. Maximum 80 characters.</p>
            @error('name')
                <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="createToken,revoke,dismissToken" class="mr-auto text-xs font-medium text-primary">Updating tokens...</span>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary min-h-11"
            >
                Create token
            </button>
        </div>
    </form>

    <section aria-labelledby="active-tokens-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="active-tokens-heading" class="text-base font-semibold text-base-content">Active tokens</h2>
        </div>

        @if ($tokens->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-base-content">No API tokens created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Create a token above to authenticate requests against <code class="font-mono text-xs text-base-content">/api/v1</code>.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table min-w-[36rem]">
                    <thead>
                        <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Last used</th>
                            <th scope="col" class="px-5 py-3">Created</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tokens as $token)
                            @php
                                $lastUsedLabel = $token->last_used_at !== null
                                    ? $token->last_used_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')
                                    : 'Never';
                                $createdLabel = $token->created_at !== null
                                    ? $token->created_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')
                                    : '-';
                            @endphp
                            <tr wire:key="api-token-{{ $token->id }}" class="hover:bg-base-200/50">
                                <td class="px-5 py-3 font-medium text-base-content">{{ $token->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-xs text-ink-muted">{{ $lastUsedLabel }}</td>
                                <td class="px-5 py-3 tabular-nums text-xs text-ink-muted">{{ $createdLabel }}</td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="revoke({{ $token->id }})"
                                        wire:confirm="Revoke this API token? Integrations using it will lose access immediately."
                                        wire:loading.attr="disabled"
                                        class="btn btn-sm btn-outline min-h-11 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                    >
                                        Revoke
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
