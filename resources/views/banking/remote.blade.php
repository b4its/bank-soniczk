<x-layouts.app title="Bank SONIC-ZK · Remote Controller Link" surface="alabaster" active="remote.index">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-10">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <p class="sonic-label text-plum">07 / SONIC-ZK REMOTE BRIDGE</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Connected Remote Controller
                    </h1>
                    <p class="mt-2 text-sm text-ink-muted">
                        Scan the QR code below from the <strong class="text-ink font-medium">SONIC-ZK Remote</strong> camera
                        (<span class="font-mono text-xs">{{ $remoteUrl }}</span>) to link this Bank SONIC-ZK account automatically.
                    </p>
                </div>

                <a
                    href="{{ $remoteUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-3 bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                >
                    <span>Open SONIC-ZK Remote</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5 space-y-5">
                    <div class="bg-sand p-6 space-y-5">
                        <div>
                            <p class="sonic-label text-ink-muted">SCAN WITH SONIC-ZK REMOTE CAMERA</p>
                            <h2 class="mt-1 text-xl font-semibold text-ink">Account Pairing QR &amp; Code</h2>
                            <p class="mt-1 text-xs text-ink-muted">
                                Point your SONIC-ZK Remote camera at this QR code to pair and enter your account automatically.
                            </p>
                        </div>

                        <div class="border border-plum bg-paper p-5 text-center space-y-4">
                            <div class="mx-auto flex h-48 w-48 items-center justify-center border border-hairline bg-paper p-3">
                                <div
                                    id="bank-pairing-qr-svg"
                                    data-qr-payload="{{ $qrPayload }}"
                                    class="h-full w-full flex items-center justify-center font-mono text-[10px] text-ink-muted"
                                >
                                    Rendering QR...
                                </div>
                            </div>

                            <div>
                                <p class="sonic-label text-ink-muted">MANUAL CODE (EXPIRES {{ $activePairing->expires_at?->diffForHumans() }})</p>
                                <p class="mt-1 font-mono text-2xl font-semibold tracking-[0.25em] text-plum">
                                    {{ $activePairing->pairing_code }}
                                </p>
                            </div>

                            <a
                                href="{{ $remoteUrl }}?pair={{ $activePairing->pairing_code }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 border border-plum bg-lavender px-4 py-2 font-mono text-[11px] text-plum uppercase transition-colors hover:bg-plum hover:text-paper"
                            >
                                <span>Launch Remote &amp; Pair →</span>
                            </a>
                        </div>

                        <form method="POST" action="{{ route('remote.pairing-code') }}">
                            @csrf
                            <button
                                type="submit"
                                class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                            >
                                <span>Regenerate QR &amp; Pairing Code</span>
                                <span aria-hidden="true">↻</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-hairline pb-3">
                        <h2 class="sonic-label text-ink-muted">PAIRED REMOTE CONTROLLERS ({{ $devices->count() }})</h2>
                        <span class="font-mono text-[11px] text-plum">{{ $user->customer_code }}</span>
                    </div>

                    @if ($devices->isEmpty())
                        <div class="sonic-card p-6 text-sm text-ink-muted">
                            No active SONIC-ZK remote paired yet. Open <span class="font-mono text-xs text-ink">{{ $remoteUrl }}</span>,
                            tap <strong class="text-ink">Open Camera to Scan QR</strong>, and scan the QR code on the left.
                        </div>
                    @else
                        <div class="divide-y divide-hairline border border-hairline bg-paper">
                            @foreach ($devices as $device)
                                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                                    <div>
                                        <div class="flex items-center gap-2.5">
                                            <span class="h-2 w-2 rounded-full bg-plum"></span>
                                            <p class="text-sm font-semibold text-ink">{{ $device->device_name }}</p>
                                            @if ($device->remote_code)
                                                <span class="border border-hairline bg-sand-soft px-2 py-0.5 font-mono text-[10px] text-ink uppercase">
                                                    {{ $device->remote_code }}
                                                </span>
                                            @endif
                                            @if ($device->last_command)
                                                <span class="border border-lavender-border bg-lavender px-2 py-0.5 font-mono text-[10px] text-plum uppercase">
                                                    {{ $device->last_command }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 font-mono text-[11px] text-ink-muted">
                                            Paired {{ $device->paired_at?->diffForHumans() }}
                                            @if ($device->last_seen_at)
                                                · Last active {{ $device->last_seen_at->diffForHumans() }}
                                            @endif
                                        </p>
                                    </div>

                                    <form method="POST" action="{{ route('remote.destroy', $device) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="border border-hairline px-3 py-1.5 font-mono text-[10px] text-terracotta uppercase transition-colors hover:border-terracotta hover:bg-terracotta hover:text-paper"
                                        >
                                            Revoke
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
