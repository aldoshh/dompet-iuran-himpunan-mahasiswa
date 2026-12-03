const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

async function postJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(payload),
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstError = Object.values(data?.errors ?? {})
            .flat()
            .find((message) => typeof message === 'string');

        throw new Error(data?.message || firstError || 'Terjadi kesalahan. Silakan coba lagi.');
    }

    return data;
}

function humanError(error) {
    if (error?.code === 4001) {
        return 'Permintaan ditolak di MetaMask.';
    }

    if (error?.code === -32002) {
        return 'Permintaan MetaMask masih menunggu. Buka ekstensi MetaMask lalu coba lagi.';
    }

    if (error instanceof Error && error.message) {
        return error.message;
    }

    return 'Terjadi kesalahan. Silakan coba lagi.';
}

function initPasswordToggle() {
    const button = document.getElementById('toggle-password');
    const input = document.getElementById('password');

    if (!button || !input) {
        return;
    }

    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
}

function initWalletLogin() {
    const root = document.getElementById('member-wallet-login');

    if (!root) {
        return;
    }

    const connectButton = document.getElementById('connect-wallet-btn');
    const signButton = document.getElementById('sign-message-btn');
    const errorBox = document.getElementById('wallet-error');
    const statusBox = document.getElementById('verify-status');
    const badge = document.getElementById('wallet-badge');
    const addressLabel = document.getElementById('wallet-address');
    const messagePanel = document.getElementById('message-panel');
    const messageLabel = document.getElementById('auth-message');

    const state = { address: null, chainId: null, message: null, busy: false };

    const setBusy = (busy) => {
        state.busy = busy;
        connectButton.disabled = busy;
        signButton.disabled = busy || !state.message;
    };

    const clearError = () => {
        errorBox.hidden = true;
        errorBox.textContent = '';
    };

    const showError = (message) => {
        errorBox.hidden = false;
        errorBox.textContent = message;
    };

    const showStatus = (message) => {
        statusBox.hidden = false;
        statusBox.textContent = message;
    };

    const clearStatus = () => {
        statusBox.hidden = true;
        statusBox.textContent = '';
    };

    const setBadge = (text, connected) => {
        badge.textContent = text;
        badge.className = connected
            ? 'inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700'
            : 'inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600';
    };

    const resetChallenge = () => {
        state.message = null;
        messageLabel.textContent = '';
        messagePanel.hidden = true;
        signButton.hidden = true;
        signButton.disabled = true;
        clearStatus();
    };

    const resetWallet = () => {
        state.address = null;
        state.chainId = null;
        addressLabel.hidden = true;
        addressLabel.textContent = '';
        setBadge('Belum terhubung', false);
        resetChallenge();
    };

    const requestChallenge = async () => {
        const data = await postJson('/auth/member/challenge', {
            address: state.address,
            chainId: state.chainId,
        });

        state.message = data.message;
        messageLabel.textContent = data.message;
        messagePanel.hidden = false;
        signButton.hidden = false;
        signButton.disabled = false;

        showStatus('Challenge dibuat. Silakan tanda tangani pesan pada MetaMask.');
    };

    connectButton.addEventListener('click', async () => {
        clearError();
        clearStatus();

        try {
            if (!window.ethereum) {
                throw new Error(
                    'MetaMask tidak terdeteksi. Pasang ekstensi MetaMask lalu muat ulang halaman ini.',
                );
            }

            setBusy(true);

            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });

            if (!accounts || accounts.length === 0) {
                throw new Error('Tidak ada akun MetaMask yang terhubung.');
            }

            const chainIdHex = await window.ethereum.request({ method: 'eth_chainId' });

            resetChallenge();

            state.address = accounts[0];
            state.chainId = parseInt(chainIdHex, 16);

            addressLabel.hidden = false;
            addressLabel.textContent = state.address;
            setBadge('Terhubung', true);

            await requestChallenge();
        } catch (error) {
            resetChallenge();
            showError(humanError(error));
            setBusy(false);
            return;
        }

        setBusy(false);
    });

    signButton.addEventListener('click', async () => {
        clearError();
        clearStatus();

        if (!state.message || !state.address) {
            showError('Hubungkan wallet terlebih dahulu.');
            return;
        }

        try {
            setBusy(true);

            const { ethers } = await import('ethers');
            const provider = new ethers.BrowserProvider(window.ethereum);
            const signer = await provider.getSigner(state.address);
            const signature = await signer.signMessage(state.message);

            const data = await postJson('/auth/member/verify', {
                address: state.address,
                message: state.message,
                signature,
            });

            showStatus('Tanda tangan terverifikasi. Mengalihkan ke dashboard...');
            window.location.href = data.redirect;
        } catch (error) {
            resetChallenge();
            showError(humanError(error));
            showStatus('Silakan klik "Hubungkan Wallet MetaMask" untuk membuat challenge baru.');
            setBusy(false);
            return;
        }

        setBusy(false);
    });

    if (window.ethereum?.on) {
        window.ethereum.on('accountsChanged', (accounts) => {
            resetWallet();
            showStatus(
                accounts?.length
                    ? 'Akun MetaMask berubah. Klik "Hubungkan Wallet MetaMask" untuk melanjutkan.'
                    : 'Wallet terputus. Klik "Hubungkan Wallet MetaMask" untuk melanjutkan.',
            );
        });

        window.ethereum.on('chainChanged', () => {
            resetWallet();
            showStatus('Jaringan MetaMask berubah. Klik "Hubungkan Wallet MetaMask" untuk melanjutkan.');
        });
    }
}

function init() {
    initPasswordToggle();
    initWalletLogin();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
