@props([
    'surface' => 'alabaster',
    'active' => 'dashboard',
])

@php
    $barBorder = match ($surface) {
        'obsidian' => 'border-obsidian-border bg-obsidian text-paper/70',
        'lavender' => 'border-lavender-border bg-lavender text-ink-muted',
        default => 'border-hairline bg-alabaster text-ink-muted',
    };
    $activeClass = match ($surface) {
        'obsidian' => 'text-paper underline underline-offset-4',
        default => 'text-plum font-semibold underline underline-offset-4',
    };
    $hoverClass = $surface === 'obsidian' ? 'hover:text-paper' : 'hover:text-ink';
@endphp

<footer class="border-t {{ $barBorder }} px-4 py-2.5 sm:px-8">
    <nav aria-label="Bank SONIC-ZK Navigation" class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 font-mono text-[10px] tracking-[0.08em] uppercase">
        @auth
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="opacity-60">Banking:</span>
                @foreach ([
                    ['route' => 'dashboard', 'label' => '01 Overview'],
                    ['route' => 'transfers.create', 'label' => '02 Transfer'],
                    ['route' => 'accounts.index', 'label' => '03 Accounts'],
                    ['route' => 'recipients.index', 'label' => '04 Contacts'],
                    ['route' => 'transactions.index', 'label' => '05 Ledger'],
                    ['route' => 'security.edit', 'label' => '06 Security'],
                    ['route' => 'remote.index', 'label' => '07 Remote'],
                ] as $item)
                    @if (Route::has($item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            class="{{ $active === $item['route'] ? $activeClass : $hoverClass }} transition-colors"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="opacity-60">{{ auth()->user()->customer_code ?? 'SONIC-MEMBER' }}</span>
                @if (Route::has('transfers.index'))
                    <a href="{{ route('transfers.index') }}" class="{{ $active === 'transfers.index' ? $activeClass : $hoverClass }} transition-colors">
                        Transfers Log
                    </a>
                @endif
            </div>
        @else
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="opacity-60">Bank SONIC-ZK:</span>
                @if (Route::has('portal'))
                    <a href="{{ route('portal') }}" class="{{ $active === 'portal' ? $activeClass : $hoverClass }} transition-colors">
                        Portal
                    </a>
                @endif
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="{{ $active === 'login' ? $activeClass : $hoverClass }} transition-colors">
                        Sign In
                    </a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="{{ $active === 'register' ? $activeClass : $hoverClass }} transition-colors">
                        Open Account
                    </a>
                @endif
            </div>

            <span class="opacity-60">Acoustic-AR &amp; ZKP Banking</span>
        @endauth
    </nav>
</footer>
