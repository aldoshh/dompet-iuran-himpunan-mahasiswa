<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\EthereumTestSigner;
use Tests\TestCase;

class MemberAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private EthereumTestSigner $signer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signer = new EthereumTestSigner;
    }

    public function test_member_login_page_renders(): void
    {
        $this->get('/login/anggota')
            ->assertOk()
            ->assertSee('Login Anggota')
            ->assertSee('Hubungkan Wallet MetaMask');
    }

    public function test_challenge_is_created_for_registered_active_member(): void
    {
        $member = $this->createMember();

        $response = $this->postJson('/auth/member/challenge', [
            'address' => $this->signer->address(),
            'chainId' => (int) config('web3.chain_id'),
        ])->assertOk();

        $message = (string) $response->json('message');

        $this->assertStringContainsString('wants you to sign in with your Ethereum account:', $message);
        $this->assertStringContainsString($this->signer->address(), $message);
        $this->assertStringContainsString('Nonce: ', $message);
        $this->assertStringContainsString('Chain ID: '.(int) config('web3.chain_id'), $message);
        $this->assertStringContainsString('Issued At:', $message);
        $this->assertStringContainsString('Expiration Time:', $message);
        $this->assertStringContainsString('URI:', $message);

        $response->assertSessionHas('member_auth_challenge');
        $this->assertSame('active', $member->status);
    }

    public function test_challenge_rejects_unregistered_wallet(): void
    {
        $this->postJson('/auth/member/challenge', [
            'address' => $this->signer->address(),
            'chainId' => (int) config('web3.chain_id'),
        ])
            ->assertStatus(404)
            ->assertJsonPath(
                'message',
                'Wallet belum terdaftar pada sistem. Silakan hubungi pengurus himpunan.',
            );
    }

    public function test_challenge_rejects_inactive_member(): void
    {
        $this->createMember(status: 'inactive');

        $this->postJson('/auth/member/challenge', [
            'address' => $this->signer->address(),
            'chainId' => (int) config('web3.chain_id'),
        ])
            ->assertStatus(403)
            ->assertJsonPath(
                'message',
                'Akun keanggotaan Anda sedang tidak aktif. Silakan hubungi pengurus himpunan.',
            );
    }

    public function test_challenge_rejects_wrong_chain_id(): void
    {
        $this->createMember();

        $this->postJson('/auth/member/challenge', [
            'address' => $this->signer->address(),
            'chainId' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Jaringan tidak sesuai. Gunakan chain ID '.(int) config('web3.chain_id').'.');
    }

    public function test_valid_signature_logs_member_in(): void
    {
        $member = $this->createMember();
        $challenge = $this->requestChallenge();

        $response = $this->postJson('/auth/member/verify', [
            'address' => $this->signer->address(),
            'message' => $challenge['message'],
            'signature' => $this->signer->sign((string) $challenge['message']),
        ]);

        $response->assertOk()->assertJsonPath('redirect', route('dashboard.anggota'));
        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->createMember();
        $challenge = $this->requestChallenge();
        $attacker = new EthereumTestSigner(str_repeat('2', 64));

        $this->postJson('/auth/member/verify', [
            'address' => $this->signer->address(),
            'message' => $challenge['message'],
            'signature' => $attacker->sign((string) $challenge['message']),
        ])->assertStatus(422);

        $this->assertGuest('member');
    }

    public function test_expired_challenge_is_rejected(): void
    {
        $this->createMember();
        $challenge = $this->requestChallenge();
        $signature = $this->signer->sign((string) $challenge['message']);

        $this->travel(6)->minutes();

        $this->postJson('/auth/member/verify', [
            'address' => $this->signer->address(),
            'message' => $challenge['message'],
            'signature' => $signature,
        ])->assertStatus(422);

        $this->travelBack();
        $this->assertGuest('member');
    }

    public function test_nonce_cannot_be_reused(): void
    {
        $this->createMember();
        $challenge = $this->requestChallenge();
        $payload = [
            'address' => $this->signer->address(),
            'message' => $challenge['message'],
            'signature' => $this->signer->sign((string) $challenge['message']),
        ];

        $this->postJson('/auth/member/verify', $payload)->assertOk();

        $this->postJson('/auth/member/verify', $payload)->assertStatus(422);
    }

    public function test_modified_message_is_rejected(): void
    {
        $this->createMember();
        $challenge = $this->requestChallenge();
        $modified = $challenge['message']."\nExtra: dimodifikasi";

        $this->postJson('/auth/member/verify', [
            'address' => $this->signer->address(),
            'message' => $modified,
            'signature' => $this->signer->sign($modified),
        ])->assertStatus(422);

        $this->assertGuest('member');
    }

    public function test_mismatched_wallet_address_is_rejected(): void
    {
        $this->createMember();
        $challenge = $this->requestChallenge();
        $other = new EthereumTestSigner(str_repeat('3', 64));

        $this->postJson('/auth/member/verify', [
            'address' => $other->address(),
            'message' => $challenge['message'],
            'signature' => $this->signer->sign((string) $challenge['message']),
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Alamat wallet tidak cocok dengan challenge yang diberikan.');

        $this->assertGuest('member');
    }

    public function test_member_deactivated_after_challenge_is_rejected_at_verify(): void
    {
        $member = $this->createMember();
        $challenge = $this->requestChallenge();
        $signature = $this->signer->sign((string) $challenge['message']);

        $member->update(['status' => 'inactive']);

        $this->postJson('/auth/member/verify', [
            'address' => $this->signer->address(),
            'message' => $challenge['message'],
            'signature' => $signature,
        ])->assertStatus(403);

        $this->assertGuest('member');
    }

    public function test_member_cannot_access_ketua_dashboard(): void
    {
        $member = $this->createMember();

        $this->actingAs($member, 'member')
            ->get('/dashboard/ketua')
            ->assertRedirect(route('login'));
    }

    public function test_member_can_logout(): void
    {
        $member = $this->createMember();

        $this->actingAs($member, 'member')
            ->post('/logout/anggota')
            ->assertRedirect(route('login.member'));

        $this->assertGuest('member');
    }

    private function createMember(string $status = 'active'): Member
    {
        return Member::factory()->create([
            'wallet_address' => strtolower($this->signer->address()),
            'status' => $status,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestChallenge(): array
    {
        return $this->postJson('/auth/member/challenge', [
            'address' => $this->signer->address(),
            'chainId' => (int) config('web3.chain_id'),
        ])->assertOk()->json();
    }
}
