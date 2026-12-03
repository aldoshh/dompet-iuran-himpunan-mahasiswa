<x-layouts.auth title="Login Anggota">
    <div class="text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-600 text-white">
            <x-icon name="wallet" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Login Anggota</h1>
        <p class="mt-1 text-sm text-slate-500">
            Masuk dengan menandatangani pesan autentikasi menggunakan wallet MetaMask Anda.
        </p>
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

    <div id="member-wallet-login" class="mt-6 space-y-4">
        <div id="wallet-error"
            class="hidden rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert"></div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Status Wallet</p>
                <span id="wallet-badge"
                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600">
                    Belum terhubung
                </span>
            </div>
            <p id="wallet-address" class="mt-2 hidden break-all font-mono text-xs text-slate-700"></p>
            <p class="mt-2 text-xs text-slate-500">
                Jaringan: Chain ID {{ $chainId }} &middot; {{ $chainName }}
            </p>
        </div>

        <button id="connect-wallet-btn" type="button"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
            <x-icon name="wallet" class="h-4 w-4" />
            <span>Hubungkan Wallet MetaMask</span>
        </button>

        <div id="message-panel" class="hidden rounded-xl border border-slate-200 p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Pesan autentikasi</p>
            <pre id="auth-message"
                class="mt-2 max-h-48 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-900 p-3 text-xs leading-relaxed text-slate-100"></pre>
        </div>

        <button id="sign-message-btn" type="button" disabled
            class="hidden w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
            <x-icon name="shield-check" class="h-4 w-4" />
            <span>Tanda Tangani Pesan</span>
        </button>

        <div id="verify-status"
            class="hidden rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800"></div>

        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-500">
            MetaMask hanya diminta menandatangani pesan autentikasi. Proses ini
            <strong class="font-semibold text-slate-700">tidak</strong> melakukan transfer aset kripto dan
            tidak meminta private key atau seed phrase.
        </p>
    </div>

    <div class="mt-6 border-t border-slate-100 pt-4 text-center text-sm text-slate-500">
        Pengurus himpunan?
        <a href="{{ route('login') }}" class="font-medium text-emerald-700 hover:text-emerald-800">
            Login Ketua / Admin
        </a>
    </div>
</x-layouts.auth>
