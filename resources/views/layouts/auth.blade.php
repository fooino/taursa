<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
            <section class="relative hidden overflow-hidden border-r border-line bg-black lg:flex lg:flex-col lg:justify-between">
                <div class="relative z-10 p-10">
                    <img src="{{ asset('logo/logo.png') }}" alt="Taursa — If you fail to plan, you plan to fail" class="h-auto max-w-full mix-blend-screen" />
                </div>

                <div class="relative z-10 max-w-xl px-10 pb-12">
                    <p class="mb-5 text-[12px] font-semibold uppercase tracking-[0.24em] text-brand">Private, local-first trading workspace</p>
                    <h1 class="text-[46px] font-semibold leading-[0.98] tracking-[-0.055em] text-ink">
                        Trade the plan,<br />not the impulse.
                    </h1>
                    <p class="mt-6 text-sm leading-7 text-muted">
                        Taursa keeps the plan, the intervention and the outcome in one private place, so the next decision starts from evidence instead of memory.
                    </p>

                    <div class="mt-10 grid grid-cols-3 border border-line bg-canvas/50">
                        <div class="border-r border-line p-4">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-brand">01</p>
                            <p class="mt-3 text-[12px] uppercase tracking-[0.16em] text-muted">Plan</p>
                            <p class="mt-1 text-sm font-medium text-ink">The thesis</p>
                        </div>
                        <div class="border-r border-line p-4">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-brand">02</p>
                            <p class="mt-3 text-[12px] uppercase tracking-[0.16em] text-muted">Execute</p>
                            <p class="mt-1 text-sm font-medium text-ink">The decision</p>
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-brand">03</p>
                            <p class="mt-3 text-[12px] uppercase tracking-[0.16em] text-muted">Review</p>
                            <p class="mt-1 text-sm font-medium text-brand">The evidence</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between border-t border-line px-10 py-5 text-[12px] uppercase tracking-[0.14em] text-muted">
                    <span>Private · Local · Yours</span>
                    <span>v{{ config('app.version') }}</span>
                </div>
            </section>

            <section class="relative flex min-h-screen items-center justify-center overflow-hidden bg-surface px-5 py-10 sm:px-8">
                <div class="grid-lines absolute inset-0 opacity-70" aria-hidden="true"></div>
                <div class="absolute -right-32 top-1/3 size-[420px] rounded-full bg-brand/10 blur-[120px]" aria-hidden="true"></div>

                <div class="relative z-10 w-full max-w-[420px] border border-line bg-surface/80 p-6 shadow-2xl backdrop-blur-sm sm:p-8">
                    <div class="mb-10 lg:hidden">
                        <x-ui.brand />
                    </div>

                    {{ $slot }}
                </div>
            </section>
        </div>

        @livewireScripts
    </body>
</html>
