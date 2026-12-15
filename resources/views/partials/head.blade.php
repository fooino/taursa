<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="theme-color" content="#17171c" />
<meta name="color-scheme" content="dark" />
<meta name="robots" content="noindex, nofollow" />

<title>{{ filled($title ?? null) ? $title.' · '.config('app.name', 'Taursa') : config('app.name', 'Taursa') }}</title>

<link rel="icon" href="/favicon.ico" sizes="any" />
<link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32" />
<link rel="apple-touch-icon" href="/apple-touch-icon.png" />

<script>
    (() => {
        try {
            const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
            document.documentElement.dataset.timezone = timezone;
            document.cookie = `taursa_timezone=${encodeURIComponent(timezone)}; path=/; max-age=31536000; SameSite=Lax`;
        } catch {
            // The server will use its configured fallback when the browser can not resolve a timezone.
        }
    })();
</script>

@if (app(App\Support\Timezone\TimezoneContext::class)->get() === 'Asia/Tehran')
    <link rel="stylesheet" href="{{ asset('vendor/pardis-jalali-datepicker.css') }}" />
    <script src="{{ asset('vendor/pardis-jalali-datepicker.js') }}"></script>
@endif

@vite(['resources/css/app.css', 'resources/js/app.js'])
