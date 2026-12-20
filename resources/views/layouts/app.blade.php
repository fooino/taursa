<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" data-pardis-theme="taursa">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div x-data="{ navOpen: false }" class="min-h-screen lg:grid lg:grid-cols-[244px_minmax(0,1fr)]">
            <aside class="sticky top-0 hidden h-screen self-start flex-col border-r border-line bg-surface lg:flex">
                <div class="border-b border-line px-5 py-5">
                    <x-ui.brand />
                </div>

                @include('partials.account-switcher')
                @include('partials.navigation')
            </aside>

            <div
                x-cloak
                x-show="navOpen"
                x-transition.opacity
                @click="navOpen = false"
                class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            <aside
                x-cloak
                x-show="navOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="fixed inset-y-0 left-0 z-50 flex w-[280px] flex-col border-r border-line bg-surface lg:hidden"
            >
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <x-ui.brand />
                    <button type="button" class="p-2 text-muted hover:text-ink" @click="navOpen = false" aria-label="Close navigation">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                @include('partials.account-switcher')
                @include('partials.navigation')
            </aside>

            <div class="flex min-h-screen min-w-0 flex-col">
                <main class="mx-auto w-full max-w-[1800px] flex-1 px-3 pb-24 pt-4 sm:px-4 lg:px-6 lg:pb-8 lg:pt-6 xl:px-8">
                    {{ $slot }}
                </main>

                <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md lg:hidden">
                    <div class="grid h-14 grid-cols-4">
                        @foreach ([
                            ['label' => 'Home', 'icon' => 'home', 'path' => 'dashboard', 'route' => 'dashboard'],
                            ['label' => 'Trades', 'icon' => 'trades', 'path' => 'trades', 'route' => 'trades.index'],
                            ['label' => 'Analytics', 'icon' => 'chart', 'path' => 'analytics', 'route' => 'analytics.index'],
                        ] as $item)
                            <a
                                href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                                wire:navigate
                                @class([
                                    'flex flex-col items-center justify-center gap-1 text-[12px] font-semibold uppercase tracking-[0.08em]',
                                    'text-brand' => request()->is($item['path'].'*'),
                                    'text-muted' => ! request()->is($item['path'].'*'),
                                ])
                            >
                                <x-ui.icon :name="$item['icon']" class="size-4" />
                                {{ $item['label'] }}
                            </a>
                        @endforeach

                        <button type="button" class="flex flex-col items-center justify-center gap-1 text-[12px] font-semibold uppercase tracking-[0.08em] text-muted" @click="navOpen = true">
                            <x-ui.icon name="more" class="size-4" />
                            More
                        </button>
                    </div>
                </nav>
            </div>
        </div>

        <div id="toast-region" class="pointer-events-none fixed bottom-20 right-4 z-[60] flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2 lg:bottom-6"></div>
    </body>
</html>
