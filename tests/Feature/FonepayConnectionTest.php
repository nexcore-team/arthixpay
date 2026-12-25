<?php

namespace Tests\Feature;

use App\Support\Fonepay\FonepayPortal;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;

class FonepayConnectionTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/fonepay-test-'.bin2hex(random_bytes(8));
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        foreach (['token.json', 'ids.json', 'cookies.txt'] as $file) {
            if (is_file($this->directory.'/'.$file)) {
                unlink($this->directory.'/'.$file);
            }
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
        parent::tearDown();
    }

    public function test_provider_errors_are_not_reported_as_missing_accounts(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push([], 429)->push([], 503)->push([], 403)]);
        foreach ([429 => 'rate limiting', 503 => 'temporarily unavailable', 403 => 'denied'] as $status => $message) {
            $result = (new FonepayPortal('merchant', 'secret', null, $this->directory))->connectionCheck();
            $this->assertSame('failed', $result['status']);
            $this->assertStringContainsString($message, $result['note']);
        }
    }

    public function test_nested_corporate_options_can_be_verified(): void
    {
        Http::fake([
            '*/auth/authentication/email-lookup' => Http::response([
                'corporateOptions' => [],
                'data' => ['corporateOptions' => [['corporateCode' => 'CORP']]],
            ]),
            '*/auth/authentication/corporate-login' => Http::response(['accessToken' => 'test-token']),
            '*/api/user/corporate-user-detail' => Http::response(['data' => ['ok' => true]]),
            '*/my-hierarchy' => Http::response(['data' => ['merchants' => [[
                'linkedMerchantId' => 123,
                'hierarchy' => ['subMerchants' => [['id' => 456, 'terminals' => [['id' => 789]]]]],
            ]]]]),
        ]);
        $result = (new FonepayPortal(' merchant ', ' secret ', null, $this->directory))->connectionCheck();
        $this->assertSame('verified', $result['status']);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/corporate-login')
            && $request['emailOrUsername'] === 'merchant' && $request['password'] === ' secret ');
    }

    public function test_successful_lookup_without_a_corporate_option_fails(): void
    {
        Http::fake(['*' => Http::response(['corporateOptions' => []])]);
        $result = (new FonepayPortal('merchant', 'secret', null, $this->directory))->connectionCheck();
        $this->assertSame('failed', $result['status']);
        $this->assertStringContainsString('did not return a corporate account', $result['note']);
    }

    public function test_direct_provider_requests_do_not_include_the_relay_secret(): void
    {
        config([
            'arthixpay.fonepay.portal_base' => 'https://corporate-kong.fonepay.com/corporate',
            'arthixpay.fonepay.relay_secret' => 'test-relay-secret',
        ]);
        Http::fake(['*' => Http::response([], 503)]);
        (new FonepayPortal('merchant', 'secret', null, $this->directory))->connectionCheck();
        Http::assertSent(fn ($request) => ! $request->hasHeader('X-ArthixPay-Relay-Secret'));
    }
}
