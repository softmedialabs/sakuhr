<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">API Tokens</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Create personal access tokens for the read-only <code class="font-mono text-xs text-ink">/api/v1</code> endpoints. Tokens inherit your current role visibility and stop working immediately if your account is deactivated.
        </p>
    </div>

    @if ($plainTextToken !== null)
        <section aria-labelledby="new-token-heading" role="status" class="rounded-lg border border-teal-primary/40 bg-teal-soft p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="new-token-heading" class="text-sm font-semibold text-teal-hover">Copy your new API token</h2>
                    <p class="mt-1 text-xs font-medium text-amber-text">
                        Store this value securely now. For security, it will never be displayed again after you leave or take another action.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="dismissToken"
                    class="inline-flex min-h-11 items-center rounded-md bg-surface px-3 py-2 text-xs font-medium text-ink hover:text-teal-primary"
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
                        class="min-h-11 flex-1 rounded-md bg-surface px-3 py-2 font-mono text-xs text-ink focus:outline-none focus:ring-2 focus:ring-teal-primary"
                    >
                    <button
                        type="button"
                        x-on:click="copyToken()"
                        x-text="copied ? 'Copied' : 'Copy token'"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-teal-primary px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teal-hover"
                    >
                        Copy token
                    </button>
                </div>

                <p class="mt-2 min-h-4 text-xs font-medium text-teal-hover" aria-live="polite">
                    <span x-show="copied" x-cloak>Token copied to clipboard.</span>
                    <span x-show="copyFailed" x-cloak class="text-status-absent">Could not copy automatically. Select the token and copy it manually.</span>
                </p>
            </div>
        </section>
    @elseif ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="rounded-lg border border-status-absent/30 bg-surface px-4 py-3 text-sm font-medium text-status-absent">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="createToken" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Create token</h2>
        </div>

        <div class="p-5 sm:p-6">
            <label for="token-name" class="block text-sm font-medium text-ink">Token name</label>
            <input
                id="token-name"
                type="text"
                wire:model="name"
                maxlength="80"
                required
                placeholder="Payroll BI sync"
                class="mt-1.5 block min-h-11 w-full max-w-md rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
            >
            <p class="mt-1.5 text-xs text-ink-muted">Use a descriptive label so you can identify and revoke this integration later. Maximum 80 characters.</p>
            @error('name')
                <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="createToken,revoke,dismissToken" class="mr-auto text-xs font-medium text-teal-primary">Updating tokens...</span>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover disabled:opacity-60"
            >
                Create token
            </button>
        </div>
    </form>

    <section aria-labelledby="active-tokens-heading" class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-4">
            <h2 id="active-tokens-heading" class="text-base font-semibold text-ink">Active tokens</h2>
        </div>

        @if ($tokens->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-ink">No API tokens created yet.</p>
                <p class="mt-1 text-xs text-ink-muted">Create a token above to authenticate requests against <code class="font-mono text-xs text-ink">/api/v1</code>.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-canvas text-xs font-medium text-ink-muted">
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Last used</th>
                            <th scope="col" class="px-5 py-3">Created</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($tokens as $token)
                            @php
                                $lastUsedLabel = $token->last_used_at !== null
                                    ? $token->last_used_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')
                                    : 'Never';
                                $createdLabel = $token->created_at !== null
                                    ? $token->created_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')
                                    : '-';
                            @endphp
                            <tr wire:key="api-token-{{ $token->id }}">
                                <td class="px-5 py-3 font-medium text-ink">{{ $token->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-xs text-ink-muted">{{ $lastUsedLabel }}</td>
                                <td class="px-5 py-3 tabular-nums text-xs text-ink-muted">{{ $createdLabel }}</td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="revoke({{ $token->id }})"
                                        wire:confirm="Revoke this API token? Integrations using it will lose access immediately."
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-11 items-center rounded-md border border-border-subtle px-3 py-2 text-xs font-medium text-status-absent hover:border-status-absent disabled:opacity-60"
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
