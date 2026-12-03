@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} &middot; {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/auth.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased">
    <div
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-900 px-4 py-10">
        <div class="pointer-events-none absolute -left-24 top-10 h-72 w-72 rounded-full bg-emerald-500/20 blur-3xl">
        </div>
        <div class="pointer-events-none absolute -right-24 bottom-10 h-72 w-72 rounded-full bg-sky-500/10 blur-3xl">
        </div>

        <div class="relative w-full max-w-md">
            <div class="flex items-center justify-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-lg">
                    <x-icon name="wallet" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-base font-semibold text-white">Dompet Iuran</p>
                    <p class="text-xs text-slate-400">Himpunan Mahasiswa</p>
                </div>
            </div>

            <div class="mt-6 rounded-2xl border border-white/10 bg-white p-6 shadow-2xl sm:p-8">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                Sistem Informasi Dompet Iuran Himpunan &middot; {{ now()->year }}
            </p>
        </div>
    </div>
</body>
</html>
