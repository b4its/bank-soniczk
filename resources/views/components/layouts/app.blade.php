@props([
    'title' => 'Bank SONIC-ZK',
    'description' => 'Acoustic-AR & Zero-Knowledge Personal Banking',
    'surface' => 'alabaster',
    'active' => 'dashboard',
    'eyewearVolume' => null,
    'clickerEnabled' => null,
    'clickerVolume' => null,
    'spatialDirection' => null,
])

@php
    $user = auth()->user();
    $resolvedEyewear = $eyewearVolume ?? ($user?->eyewear_volume ?? 65);
    $resolvedClickerEnabled = $clickerEnabled ?? ($user?->clicker_enabled ?? true);
    $resolvedClickerVolume = $clickerVolume ?? ($user?->clicker_volume ?? 50);
    $resolvedSpatialDirection = $spatialDirection ?? ($user?->spatial_direction ?? 'center');

    $bodyClass = match ($surface) {
        'obsidian' => 'bg-obsidian text-paper',
        'lavender' => 'bg-lavender text-ink',
        default => 'bg-alabaster text-ink',
    };

    $headerClass = match ($surface) {
        'obsidian' => 'border-b border-obsidian-border bg-obsidian text-paper',
        'lavender' => 'border-b border-lavender-border bg-lavender text-ink',
        default => 'border-b border-hairline bg-alabaster text-ink',
    };

    $linkIdle = $surface === 'obsidian' ? 'text-paper/65 hover:text-paper' : 'text-ink-muted hover:text-plum';
    $linkActive = $surface === 'obsidian' ? 'text-paper font-semibold underline underline-offset-4' : 'text-plum font-semibold underline underline-offset-4';
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="{{ $bodyClass }} min-h-dvh flex flex-col justify-between antialiased selection:bg-plum selection:text-paper"
    data-eyewear-volume="{{ $resolvedEyewear }}"
    data-clicker-enabled="{{ $resolvedClickerEnabled ? '1' : '0' }}"
    data-clicker-volume="{{ $resolvedClickerVolume }}"
    data-spatial-direction="{{ $resolvedSpatialDirection }}"
    data-tts-url="{{ route('tts.synthesize') }}"
    data-tts-voice="{{ config('services.azure_speech.voice') }}"
    data-tts-azure="{{ filled(config('services.azure_speech.key')) ? '1' : '0' }}"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-plum focus:px-3.5 focus:py-2 focus:font-mono focus:text-[11px] focus:uppercase focus:tracking-widest focus:text-paper"
    >
        Skip to content
    </a>

    <header class="{{ $headerClass }} px-6 py-4 sm:px-8">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4">
            <a href="{{ auth()->check() && Route::has('dashboard') ? route('dashboard') : url('/') }}" class="inline-flex items-center gap-2.5">
                <x-sonic.brand-mark :tone="$surface === 'obsidian' ? 'light' : 'dark'" />
                <span class="font-mono text-xs font-semibold tracking-[0.14em] uppercase">BANK SONIC-ZK</span>
            </a>

            @auth
                <nav aria-label="Primary" class="hidden md:flex items-center gap-5 font-mono text-[11px] tracking-[0.08em] uppercase">
                    @if (Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}" class="{{ $active === 'dashboard' ? $linkActive : $linkIdle }} transition-colors">Overview</a>
                    @endif
                    @if (Route::has('transfers.create'))
                        <a href="{{ route('transfers.create') }}" class="{{ $active === 'transfers.create' ? $linkActive : $linkIdle }} transition-colors">Transfer</a>
                    @endif
                    @if (Route::has('accounts.index'))
                        <a href="{{ route('accounts.index') }}" class="{{ $active === 'accounts.index' ? $linkActive : $linkIdle }} transition-colors">Accounts</a>
                    @endif
                    @if (Route::has('recipients.index'))
                        <a href="{{ route('recipients.index') }}" class="{{ $active === 'recipients.index' ? $linkActive : $linkIdle }} transition-colors">Contacts</a>
                    @endif
                    @if (Route::has('transactions.index'))
                        <a href="{{ route('transactions.index') }}" class="{{ $active === 'transactions.index' ? $linkActive : $linkIdle }} transition-colors">Ledger</a>
                    @endif
                    @if (Route::has('remote.index'))
                        <a href="{{ route('remote.index') }}" class="{{ $active === 'remote.index' ? $linkActive : $linkIdle }} transition-colors">Remote</a>
                    @endif
                    @if (Route::has('security.edit'))
                        <a href="{{ route('security.edit') }}" class="{{ $active === 'security.edit' ? $linkActive : $linkIdle }} transition-colors">Security</a>
                    @endif
                </nav>

                <div class="flex items-center gap-3">
                    @if (Route::has('remote.launch'))
                        <a
                            href="{{ route('remote.launch') }}"
                            class="inline-flex items-center gap-1.5 border px-2.5 py-1.5 font-mono text-[10px] tracking-[0.08em] uppercase transition-colors {{ $surface === 'obsidian' ? 'border-plum-soft/60 bg-plum text-paper hover:bg-plum-hover' : 'border-plum bg-lavender text-plum hover:bg-plum hover:text-paper' }}"
                        >
                            <span>Remote</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    @endif

                    @if (Route::has('privacy-shield.toggle'))
                        @php $isShielded = (bool) $user?->privacy_shield; @endphp
                        <form method="POST" action="{{ route('privacy-shield.toggle') }}">
                            @csrf
                            <button
                                type="submit"
                                aria-pressed="{{ $isShielded ? 'true' : 'false' }}"
                                aria-label="{{ $isShielded ? 'Show balances (Privacy Shield active)' : 'Hide balances (Privacy Shield inactive)' }}"
                                title="{{ $isShielded ? 'Balances hidden — click to show' : 'Balances visible — click to hide' }}"
                                class="inline-flex items-center justify-center border p-1.5 transition-colors {{ $surface === 'obsidian' ? ($isShielded ? 'border-plum-soft bg-plum text-paper' : 'border-obsidian-border text-paper/80 hover:border-plum-soft hover:text-paper') : ($isShielded ? 'border-plum bg-plum text-paper' : 'border-hairline bg-paper text-ink-muted hover:border-plum hover:text-plum') }}"
                            >
                                <x-sonic.eye-icon :closed="$isShielded" />
                                <span class="sr-only">{{ $isShielded ? 'Balances hidden' : 'Balances visible' }}</span>
                            </button>
                        </form>
                    @endif

                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="sonic-label {{ $linkIdle }} transition-colors"
                            >
                                Sign Out
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <div class="flex items-center gap-4">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="sonic-label {{ $linkIdle }} transition-colors">Sign In</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="bg-plum px-3.5 py-2 font-mono text-[11px] tracking-[0.08em] text-paper uppercase transition-colors hover:bg-plum-hover">
                            Open Account
                        </a>
                    @endif
                </div>
            @endauth
        </div>
    </header>

    @if (session('status') || session('error'))
        <div class="mx-auto w-full max-w-6xl px-6 pt-5 sm:px-8">
            @if (session('status'))
                <div role="status" class="border border-lavender-border bg-lavender px-4 py-2.5 font-mono text-xs text-plum">
                    ✓ {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="border border-terracotta/40 bg-paper px-4 py-2.5 font-mono text-xs text-terracotta">
                    ✕ {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}

    <x-sonic.flow-dock :surface="$surface" :active="$active" />
</body>
</html>
