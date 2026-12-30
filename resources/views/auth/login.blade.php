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
                        Scan your SONIC-ZK mobile pass via camera by default, or sign in below using your registered email and password.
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

                <div class="lg:col-span-7 space-y-6">
                    {{-- Default Primary Option: Open Camera to Scan QR --}}
                    <section aria-labelledby="qr-login-heading" class="border border-obsidian-border bg-obsidian p-6 text-paper sm:p-8 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] tracking-[0.08em] text-plum-soft uppercase">DEFAULT SIGN IN · CAMERA QR</p>
                                <h2 id="qr-login-heading" class="mt-1 text-xl font-semibold text-paper">
                                    Scan QR Pass with Camera
                                </h2>
                            </div>
                            <span class="border border-obsidian-border bg-obsidian-panel px-2.5 py-1 font-mono text-[10px] tracking-[0.08em] text-plum-soft uppercase">
                                SONIC-ZK QR
                            </span>
                        </div>

                        <div class="relative flex min-h-56 items-center justify-center overflow-hidden border border-obsidian-border bg-obsidian-panel">
                            <div id="qr-camera-placeholder" class="flex flex-col items-center justify-center px-6 py-8 text-center">
                                <x-sonic.reticle tone="light" size="md">
                                    <svg class="h-8 w-8 text-plum-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2" stroke-linecap="round" />
                                        <rect x="7" y="7" width="4" height="4" />
                                        <rect x="13" y="7" width="4" height="4" />
                                        <rect x="7" y="13" width="4" height="4" />
                                        <path d="M13 13h4v4h-2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </x-sonic.reticle>
                                <p class="mt-4 font-mono text-[11px] tracking-[0.08em] text-paper/75 uppercase">
                                    CAMERA STANDBY — READY TO SCAN QR
                                </p>
                            </div>

                            <video
                                id="qr-camera-video"
                                class="hidden h-64 w-full object-cover"
                                playsinline
                                muted
                                autoplay
                            ></video>

                            <div id="qr-scan-reticle-overlay" class="pointer-events-none absolute inset-0 hidden items-center justify-center">
                                <div class="relative h-36 w-36">
                                    <span class="absolute top-0 left-0 h-4 w-4 border-t-2 border-l-2 border-plum-soft"></span>
                                    <span class="absolute top-0 right-0 h-4 w-4 border-t-2 border-r-2 border-plum-soft"></span>
                                    <span class="absolute bottom-0 left-0 h-4 w-4 border-b-2 border-l-2 border-plum-soft"></span>
                                    <span class="absolute bottom-0 right-0 h-4 w-4 border-b-2 border-r-2 border-plum-soft"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <button
                                type="button"
                                id="open-qr-camera-btn"
                                class="flex flex-1 items-center justify-between border border-plum-soft/50 bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                            >
                                <span>Open Camera to Scan QR</span>
                                <span aria-hidden="true">◎</span>
                            </button>
                            <button
                                type="button"
                                id="stop-qr-camera-btn"
                                class="hidden border border-obsidian-border bg-obsidian-panel px-4 py-3 font-mono text-xs text-paper/80 uppercase transition-colors hover:border-terracotta hover:text-terracotta"
                            >
                                Stop Camera
                            </button>
                        </div>

                        <p id="qr-camera-status" aria-live="polite" class="font-mono text-[11px] text-plum-soft"></p>

                        <form id="qr-login-form" method="POST" action="{{ route('login.qr') }}" class="border-t border-obsidian-border pt-4 space-y-3">
                            @csrf
                            <div>
                                <label for="qr_token_input" class="sonic-label block text-paper/65">
                                    QR PASS TOKEN (AUTO-FILLED ON CAMERA SCAN)
                                </label>
                                <div class="mt-2 flex gap-2">
                                    <input
                                        id="qr_token_input"
                                        type="text"
                                        name="qr_token"
                                        value="{{ old('qr_token') }}"
                                        placeholder="Scan QR with camera or paste signed QR token"
                                        class="sonic-input-obsidian flex-1 font-mono text-xs"
                                    >
                                    <button
                                        type="submit"
                                        class="border border-obsidian-border bg-obsidian-panel px-4 py-2 font-mono text-[11px] text-paper uppercase transition-colors hover:border-plum-soft"
                                    >
                                        Verify QR
                                    </button>
                                </div>
                                @error('qr_token')
                                    <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                                @enderror
                            </div>

                            @if ($demoQrToken)
                                <button
                                    type="button"
                                    data-demo-qr-fill="{{ $demoQrToken }}"
                                    class="font-mono text-[10px] tracking-[0.08em] text-plum-soft uppercase underline underline-offset-4 hover:text-paper"
                                >
                                    Simulate Valid QR Scan (Raka Demo Pass) →
                                </button>
                            @endif
                        </form>
                    </section>

                    {{-- Divider --}}
                    <div class="flex items-center gap-4">
                        <div class="h-px flex-1 bg-hairline"></div>
                        <span class="sonic-label text-ink-muted">OR SIGN IN WITH EMAIL &amp; PASSWORD</span>
                        <div class="h-px flex-1 bg-hairline"></div>
                    </div>

                    {{-- Secondary Option: Email & Password --}}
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
                                class="sonic-input mt-2"
                                placeholder="raka@banksonic.test"
                            >
                            @error('email')
                                <p class="mt-1.5 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="sonic-label block text-ink-muted">PASSWORD</label>
                            <x-sonic.secret-input
                                id="password"
                                name="password"
                                label="password"
                                autocomplete="current-password"
                            />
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
                            <span>Sign In with Email &amp; Password</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
