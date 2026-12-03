<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;
use Zbkm\Siwe\Ethereum\Signature;
use Zbkm\Siwe\NonceManager;
use Zbkm\Siwe\SiweMessage;
use Zbkm\Siwe\SiweMessageParams;

class MemberLoginController extends Controller
{
    private const CHALLENGE_KEY = 'member_auth_challenge';

    public function create(): View|RedirectResponse
    {
        if (Auth::guard('member')->check()) {
            return redirect()->route('dashboard.anggota');
        }

        return view('auth.member-login', [
            'chainId' => (int) config('web3.chain_id'),
            'chainName' => (string) config('web3.chain_name'),
        ]);
    }

    public function challenge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'chainId' => ['required', 'integer'],
        ], [
            'address.required' => 'Alamat wallet wajib dikirim.',
            'address.regex' => 'Format alamat wallet tidak valid.',
            'chainId.required' => 'Chain ID wajib dikirim.',
            'chainId.integer' => 'Chain ID tidak valid.',
        ]);

        $chainId = (int) config('web3.chain_id');

        if ((int) $data['chainId'] !== $chainId) {
            return response()->json([
                'message' => "Jaringan tidak sesuai. Gunakan chain ID {$chainId}.",
            ], 422);
        }

        $member = $this->findMemberByWallet($data['address']);

        if ($member === null) {
            return response()->json([
                'message' => 'Wallet belum terdaftar pada sistem. Silakan hubungi pengurus himpunan.',
            ], 404);
        }

        if ($member->status !== 'active') {
            return response()->json([
                'message' => 'Akun keanggotaan Anda sedang tidak aktif. Silakan hubungi pengurus himpunan.',
            ], 403);
        }

        $ttl = max(60, (int) config('web3.challenge_ttl', 300));
        $issuedAt = now()->utc();
        $expiresAt = $issuedAt->copy()->addSeconds($ttl);

        $params = new SiweMessageParams(
            address: $data['address'],
            chainId: $chainId,
            domain: $request->getHost(),
            uri: $request->getSchemeAndHttpHost().'/login/anggota',
            issuedAt: $issuedAt,
            nonce: NonceManager::generate(),
            statement: 'Masuk ke Sistem Informasi Dompet Iuran Himpunan. Tanda tangan ini tidak melakukan transaksi blockchain.',
            expirationTime: $expiresAt,
        );

        $message = SiweMessage::create($params);

        $request->session()->put(self::CHALLENGE_KEY, [
            'message' => $message,
            'nonce' => $params->nonce,
            'address' => $data['address'],
            'chain_id' => $chainId,
            'domain' => $params->domain,
            'expires_at' => $expiresAt->getTimestamp(),
        ]);

        return response()->json([
            'message' => $message,
            'nonce' => $params->nonce,
            'chain_id' => $chainId,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'message' => ['required', 'string', 'max:4000'],
            'signature' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{130}$/'],
        ], [
            'address.required' => 'Alamat wallet wajib dikirim.',
            'address.regex' => 'Format alamat wallet tidak valid.',
            'message.required' => 'Pesan autentikasi wajib dikirim.',
            'signature.required' => 'Tanda tangan wajib dikirim.',
            'signature.regex' => 'Format tanda tangan tidak valid.',
        ]);

        $challenge = $request->session()->pull(self::CHALLENGE_KEY);

        if (! is_array($challenge)) {
            return $this->failure('Sesi autentikasi tidak ditemukan atau sudah digunakan. Silakan hubungkan ulang wallet.');
        }

        if (now()->getTimestamp() > (int) ($challenge['expires_at'] ?? 0)) {
            return $this->failure('Sesi autentikasi sudah kedaluwarsa. Silakan hubungkan ulang wallet.');
        }

        if (! hash_equals((string) ($challenge['message'] ?? ''), $data['message'])) {
            return $this->failure('Pesan autentikasi tidak cocok dengan challenge yang diberikan.');
        }

        if (! hash_equals(strtolower((string) ($challenge['address'] ?? '')), strtolower($data['address']))) {
            return $this->failure('Alamat wallet tidak cocok dengan challenge yang diberikan.');
        }

        try {
            $params = SiweMessage::parse($data['message']);

            SiweMessage::validateOrFail($params, [
                'nonce' => (string) $challenge['nonce'],
                'address' => (string) $challenge['address'],
                'chainId' => (int) $challenge['chain_id'],
                'domain' => (string) $challenge['domain'],
            ]);
        } catch (Throwable) {
            return $this->failure('Pesan autentikasi tidak valid.');
        }

        if ($params->expirationTime !== null && $params->expirationTime->getTimestamp() <= now()->getTimestamp()) {
            return $this->failure('Sesi autentikasi sudah kedaluwarsa. Silakan hubungkan ulang wallet.');
        }

        try {
            $canonicalMessage = SiweMessage::create($params);
            $signatureValid = hash_equals($canonicalMessage, $data['message'])
                && Signature::verifyMessage($data['message'], $data['signature'], $params->address);
        } catch (Throwable) {
            $signatureValid = false;
        }

        if (! $signatureValid) {
            return $this->failure('Tanda tangan tidak valid. Silakan hubungkan ulang wallet dan coba lagi.');
        }

        $member = $this->findMemberByWallet($params->address);

        if ($member === null) {
            return $this->failure('Wallet belum terdaftar pada sistem. Silakan hubungi pengurus himpunan.', 404);
        }

        if ($member->status !== 'active') {
            return $this->failure('Akun keanggotaan Anda sedang tidak aktif. Silakan hubungi pengurus himpunan.', 403);
        }

        Auth::guard('member')->login($member);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Autentikasi berhasil.',
            'redirect' => route('dashboard.anggota'),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->forget(self::CHALLENGE_KEY);
        $request->session()->regenerateToken();

        return redirect()->route('login.member')->with('status', 'Anda telah keluar dari akun anggota.');
    }

    private function findMemberByWallet(string $address): ?Member
    {
        return Member::query()
            ->whereRaw('LOWER(wallet_address) = ?', [strtolower($address)])
            ->first();
    }

    private function failure(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
