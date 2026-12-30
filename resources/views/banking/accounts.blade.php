@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Accounts & Vaults" surface="alabaster" active="accounts.index">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-10">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <p class="sonic-label text-plum">03 / ACCOUNT MANAGEMENT</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Checking &amp; Savings Vaults
                    </h1>
                </div>
                @if (Route::has('transfers.create'))
                    <a
                        href="{{ route('transfers.create') }}"
                        class="inline-flex items-center gap-3 bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                    >
                        <span>New Transfer</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @endif
            </div>

            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7 space-y-5">
                    @foreach ($accounts as $account)
                        <section class="sonic-card p-6 space-y-5">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="sonic-label text-ink-muted">{{ $account->account_type->label() }}</span>
                                        @if ($account->is_primary)
                                            <span class="border border-lavender-border bg-lavender px-2 py-0.5 font-mono text-[10px] text-plum uppercase">Primary</span>
                                        @endif
                                    </div>
                                    <h2 class="mt-1.5 text-xl font-semibold text-ink">{{ $account->account_name }}</h2>
                                    <p class="font-mono text-xs text-ink-muted">{{ MoneyFormatter::accountNumber($account->account_number, $masked) }}</p>
                                </div>

                                <div class="text-right">
                                    <p class="text-2xl font-semibold text-ink sonic-tabular">
                                        {{ MoneyFormatter::idr($account->balance, $masked) }}
                                    </p>
                                    <p class="mt-1 font-mono text-[11px] uppercase {{ $account->isActive() ? 'text-plum' : 'text-terracotta' }}">
                                        ● {{ $account->status->label() }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-3 border-t border-hairline pt-4 sm:grid-cols-3 text-xs">
                                <div>
                                    <span class="sonic-label block text-ink-muted">DAILY LIMIT</span>
                                    <span class="mt-1 block font-mono font-medium text-ink sonic-tabular">{{ MoneyFormatter::idr($account->daily_limit, $masked) }}</span>
                                </div>
                                <div>
                                    <span class="sonic-label block text-ink-muted">USED TODAY</span>
                                    <span class="mt-1 block font-mono font-medium text-ink sonic-tabular">{{ MoneyFormatter::idr($account->todayOutgoingTotal(), $masked) }}</span>
                                </div>
                                <div class="sm:text-right">
                                    <form method="POST" action="{{ route('accounts.toggle-status', $account) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="border px-3 py-1.5 font-mono text-[10px] uppercase transition-colors {{ $account->isActive() ? 'border-terracotta/40 text-terracotta hover:bg-terracotta hover:text-paper' : 'border-plum text-plum hover:bg-plum hover:text-paper' }}"
                                        >
                                            {{ $account->isActive() ? 'Freeze Account' : 'Unfreeze Account' }}
                                        </button>
                                    </form>
                                </div>
                            </div>

                            @if ($account->isActive())
                                <form method="POST" action="{{ route('accounts.deposit', $account) }}" class="border-t border-hairline pt-4">
                                    @csrf
                                    <p class="sonic-label text-ink-muted">INSTANT TOP-UP DEPOSIT</p>
                                    <div class="mt-2.5 flex flex-col gap-2.5 sm:flex-row">
                                        <input
                                            type="number"
                                            name="amount"
                                            min="10000"
                                            step="10000"
                                            required
                                            placeholder="Amount (min 10000)"
                                            class="sonic-input flex-1 font-mono"
                                        >
                                        <input
                                            type="text"
                                            name="source_label"
                                            maxlength="120"
                                            placeholder="Deposit note (optional)"
                                            class="sonic-input flex-1"
                                        >
                                        <button
                                            type="submit"
                                            class="bg-plum px-4 py-2.5 font-mono text-xs text-paper uppercase transition-colors hover:bg-plum-hover"
                                        >
                                            + Credit
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </section>
                    @endforeach
                </div>

                <div class="lg:col-span-5">
                    <form method="POST" action="{{ route('accounts.store') }}" class="bg-sand p-6 space-y-5">
                        @csrf
                        <div>
                            <p class="sonic-label text-ink-muted">OPEN ADDITIONAL VAULT</p>
                            <h2 class="mt-1.5 text-xl font-semibold text-ink">Create New Account</h2>
                            <p class="mt-1 text-xs text-ink-muted">
                                Separate emergency savings from daily spending, then move funds instantly with Rp 0 fee.
                            </p>
                        </div>

                        <div>
                            <label for="account_name" class="sonic-label block text-ink-muted">ACCOUNT LABEL</label>
                            <input
                                id="account_name"
                                type="text"
                                name="account_name"
                                value="{{ old('account_name') }}"
                                required
                                placeholder="Tax Reserve Vault"
                                class="sonic-input mt-2"
                            >
                            @error('account_name')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="account_type" class="sonic-label block text-ink-muted">ACCOUNT TYPE</label>
                            <select id="account_type" name="account_type" class="sonic-input mt-2">
                                <option value="savings">Savings Vault</option>
                                <option value="checking">Checking Account</option>
                            </select>
                        </div>

                        <div>
                            <label for="initial_deposit" class="sonic-label block text-ink-muted">OPENING DEPOSIT (OPTIONAL IDR)</label>
                            <input
                                id="initial_deposit"
                                type="number"
                                name="initial_deposit"
                                min="0"
                                step="10000"
                                value="{{ old('initial_deposit', 0) }}"
                                class="sonic-input mt-2 font-mono"
                            >
                            @error('initial_deposit')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Open Account</span>
                            <span aria-hidden="true">+</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
