<x-layouts.app title="Bank SONIC-ZK · Sign In" surface="alabaster" active="login">
    <main id="main-content" class="flex-1 flex items-center">
        <div class="mx-auto w-full max-w-5xl px-6 py-10 sm:px-8 sm:py-14">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
                <div class="lg:col-span-5">
                    <p class="sonic-label text-plum">CUSTOMER ACCESS</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Sign in to your<br>vault.
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                        Access checking accounts, instant BI-FAST transfers, and private audio receipts.
                    </p>

                    <div class="mt-8 border border-hairline bg-sand p-5">
                        <p class="sonic-label text-ink-muted">DEMO CREDENTIALS</p>
                        <div class="mt-3 space-y-2 font-mono text-xs text-ink">
                            <p>Email: raka@banksonic.test</p>
                            <p>Password: password · PIN: 123456</p>
                        </div>
                        <form method="POST" action="{{ route('login.demo') }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="email" value="raka@banksonic.test">
                            <button
                                type="submit"
                                class="flex w-full items-center justify-between border border-plum bg-paper px-4 py-2.5 font-mono text-[11px] text-plum uppercase transition-colors hover:bg-lavender"
                            >
                                <span>One-Click Demo Sign In</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <form method="POST" action="{{ route('login.store') }}" class="sonic-card p-6 sm:p-8 space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="sonic-label block text-ink-muted">EMAIL ADDRESS</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                class="sonic-input mt-2"
                                placeholder="raka@banksonic.test"
                            >
                            @error('email')
                                <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="sonic-label block text-ink-muted">PASSWORD</label>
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

                        <div class="flex items-center justify-between pt-1">
                            <label class="inline-flex items-center gap-2 text-xs text-ink-muted">
                                <input type="checkbox" name="remember" class="h-4 w-4 accent-plum">
                                <span>Keep session active</span>
                            </label>

                            <a href="{{ route('register') }}" class="font-mono text-[11px] text-plum uppercase hover:underline underline-offset-4">
                                Open New Account →
                            </a>
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Sign In</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
