<x-layouts.app title="Bank SONIC-ZK · Personal & Acoustic-AR Banking" surface="alabaster" active="portal">
    <main id="main-content" class="flex-1 flex items-center">
        <div class="mx-auto w-full max-w-6xl px-6 py-10 sm:px-8 sm:py-16">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-16">
                <div class="lg:col-span-7">
                    <p class="sonic-label text-plum">ACOUSTIC-AR &amp; ZERO-KNOWLEDGE BANKING</p>
                    <h1 class="mt-3 text-4xl font-semibold leading-[1.08] tracking-tight text-ink sm:text-5xl lg:text-[3.25rem]">
                        Move money.<br>Private by default.
                    </h1>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-ink-muted sm:text-base">
                        Built on the SONIC-ZK design language: crisp double-entry transfers, BI-FAST interbank clearing,
                        Obsidian PIN authorization vaults, and bone-conduction audio receipts.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <a
                            href="{{ route('login') }}"
                            class="flex items-center justify-between bg-plum px-6 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover sm:min-w-56"
                        >
                            <span>Sign In to Banking</span>
                            <span aria-hidden="true">→</span>
                        </a>
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex items-center justify-center border border-hairline bg-paper px-6 py-3.5 font-mono text-xs tracking-[0.08em] text-ink uppercase transition-colors hover:border-plum hover:text-plum"
                        >
                            Open New Account
                        </a>
                    </div>

                    <div class="mt-8 border-t border-hairline pt-5">
                        <p class="sonic-label text-ink-muted">INSTANT DEMO ACCESS (PIN: 123456)</p>
                        <div class="mt-3 flex flex-wrap gap-2.5">
                            <form method="POST" action="{{ route('login.demo') }}">
                                @csrf
                                <input type="hidden" name="email" value="raka@banksonic.test">
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 border border-hairline bg-paper px-4 py-2.5 text-xs font-medium text-ink transition-colors hover:border-plum hover:bg-lavender/50"
                                >
                                    <span>Enter as Raka Pratama</span>
                                    <span class="font-mono text-[11px] text-plum">SNK-88401 →</span>
                                </button>
                            </form>

                            <form method="POST" action="{{ route('login.demo') }}">
                                @csrf
                                <input type="hidden" name="email" value="siti@banksonic.test">
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 border border-hairline bg-paper px-4 py-2.5 text-xs font-medium text-ink transition-colors hover:border-plum hover:bg-lavender/50"
                                >
                                    <span>Enter as Siti Nurhaliza</span>
                                    <span class="font-mono text-[11px] text-plum">SNK-88402 →</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="bg-sand p-6 sm:p-8">
                        <div class="flex items-center justify-between font-mono text-[11px] tracking-[0.08em] text-ink-muted uppercase">
                            <span>TRANSFER ARCHITECTURE</span>
                            <span>01 / 03</span>
                        </div>

                        <div class="my-8 flex items-center justify-center">
                            <x-sonic.reticle size="lg">
                                <svg class="h-12 w-12 text-plum" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                    <path d="M4 8h13l-3-3m3 3l-3 3" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M20 16H7l3 3m-3-3l3-3" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </x-sonic.reticle>
                        </div>

                        <div class="divide-y divide-hairline border-t border-b border-hairline bg-paper px-4 text-xs">
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Internal SONIC-ZK Rail</span>
                                <span class="font-mono font-semibold text-ink">Rp 0 · Instant</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">BI-FAST Interbank</span>
                                <span class="font-mono font-semibold text-ink">Rp 2.500</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Authorization Vault</span>
                                <span class="font-mono font-semibold text-plum">Obsidian PIN + ZKP</span>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between">
                            <button
                                type="button"
                                id="test-spatial-audio-btn"
                                class="inline-flex items-center gap-2 font-mono text-[11px] tracking-[0.08em] text-plum uppercase hover:underline underline-offset-4"
                            >
                                <span>Test Spatial Audio Cue</span>
                                <span aria-hidden="true">▷</span>
                            </button>
                            <span id="spatial-audio-status" aria-live="polite" class="font-mono text-[10px] text-ink-muted"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="border-t border-hairline bg-alabaster px-6 py-4 sm:px-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 text-xs">
            <div>
                <span class="sonic-label text-ink-muted">CLEARING LEDGER</span>
                <strong class="ml-2 font-semibold text-ink">Atomic Double-Entry</strong>
            </div>
            <div>
                <span class="sonic-label text-ink-muted">AUDIO HANDOFF</span>
                <strong class="ml-2 font-semibold text-ink">Eyewear &amp; Clicker Ready</strong>
            </div>
            <div>
                <span class="sonic-label text-ink-muted">PRIVACY SHIELD</span>
                <strong class="ml-2 font-semibold text-ink">Available</strong>
            </div>
        </div>
    </div>
</x-layouts.app>
