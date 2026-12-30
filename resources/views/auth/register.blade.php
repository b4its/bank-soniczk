<x-layouts.app title="Bank SONIC-ZK · Open Account" surface="alabaster" active="register">
    <main id="main-content" class="flex-1 flex items-center">
        <div class="mx-auto w-full max-w-5xl px-6 py-10 sm:px-8 sm:py-14">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
                <div class="lg:col-span-5">
                    <p class="sonic-label text-plum">NEW CUSTOMER ONBOARDING</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Open a Bank<br>SONIC-ZK account.
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                        Your Primary Checking account opens immediately with an Rp 5.000.000 welcome balance and a 6-digit
                        authorization PIN.
                    </p>

                    <div class="mt-8 divide-y divide-hairline border-t border-b border-hairline text-xs">
                        <div class="flex items-center justify-between py-3">
                            <span class="text-ink-muted">Monthly Maintenance</span>
                            <span class="font-mono font-semibold text-ink">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-ink-muted">Daily Transfer Limit</span>
                            <span class="font-mono font-semibold text-ink">Rp 50.000.000</span>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-ink-muted">Welcome Balance</span>
                            <span class="font-mono font-semibold text-plum">Rp 5.000.000</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <form method="POST" action="{{ route('register.store') }}" class="sonic-card p-6 sm:p-8 space-y-5">
                        @csrf

                        <div>
                            <label for="name" class="sonic-label block text-ink-muted">FULL LEGAL NAME</label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                class="sonic-input mt-2"
                                placeholder="Nadia Kusuma"
                            >
                            @error('name')
                                <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="sonic-label block text-ink-muted">EMAIL ADDRESS</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                class="sonic-input mt-2"
                                placeholder="nadia@example.com"
                            >
                            @error('email')
                                <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="sonic-label block text-ink-muted">PASSWORD (MIN 8)</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    class="sonic-input mt-2"
                                    placeholder="••••••••"
                                >
                                @error('password')
                                    <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="sonic-label block text-ink-muted">CONFIRM PASSWORD</label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    required
                                    class="sonic-input mt-2"
                                    placeholder="••••••••"
                                >
                            </div>
                        </div>

                        <div class="grid gap-4 border-t border-hairline pt-4 sm:grid-cols-2">
                            <div>
                                <label for="transaction_pin" class="sonic-label block text-ink-muted">6-DIGIT TRANSACTION PIN</label>
                                <input
                                    id="transaction_pin"
                                    type="password"
                                    name="transaction_pin"
                                    inputmode="numeric"
                                    maxlength="6"
                                    required
                                    class="sonic-input mt-2 font-mono tracking-[0.25em]"
                                    placeholder="123456"
                                >
                                @error('transaction_pin')
                                    <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="transaction_pin_confirmation" class="sonic-label block text-ink-muted">CONFIRM PIN</label>
                                <input
                                    id="transaction_pin_confirmation"
                                    type="password"
                                    name="transaction_pin_confirmation"
                                    inputmode="numeric"
                                    maxlength="6"
                                    required
                                    class="sonic-input mt-2 font-mono tracking-[0.25em]"
                                    placeholder="123456"
                                >
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Open Checking Account</span>
                            <span aria-hidden="true">✓</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
