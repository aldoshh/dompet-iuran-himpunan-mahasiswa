<x-layouts.auth title="Login Pengurus">
    <div class="text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-white">
            <x-icon name="lock-closed" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Login Ketua / Admin</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk menggunakan email dan password pengurus.</p>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                autocomplete="username" inputmode="email"
                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                placeholder="nama@himpunan.ac.id">
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <div class="relative mt-1">
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-24 text-sm shadow-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                    placeholder="Masukkan password">
                <button type="button" id="toggle-password"
                    class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3 text-xs font-medium text-slate-500 hover:text-slate-800"
                    aria-label="Tampilkan password">Tampilkan</button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"
                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
            Ingat saya
        </label>

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
            <x-icon name="lock-closed" class="h-4 w-4" />
            Masuk
        </button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-4 text-center text-sm text-slate-500">
        Anda anggota?
        <a href="{{ route('login.member') }}" class="font-medium text-emerald-700 hover:text-emerald-800">
            Login dengan MetaMask
        </a>
    </div>
</x-layouts.auth>
