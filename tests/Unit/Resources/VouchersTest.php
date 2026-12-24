<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Unit\Resources;

use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Jonathan8312\Siigo\Auth\AuthCredentials;
use Jonathan8312\Siigo\Auth\AuthenticationManager;
use Jonathan8312\Siigo\Auth\CacheTokenRepository;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\CustomerRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\DocumentRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Payment;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherData;
use Jonathan8312\Siigo\Enums\VoucherType;
use Jonathan8312\Siigo\Http\Client;
use Jonathan8312\Siigo\Http\ClientConfiguration;
use Jonathan8312\Siigo\Resources\Vouchers;
use PHPUnit\Framework\TestCase;

final class VouchersTest extends TestCase
{
    public function test_create_sends_the_idempotency_key_and_decodes_the_response(): void
    {
        $http = $this->fakeHttp();
        $http->fake(['https://api.siigo.test/v1/vouchers' => $http->response(['id' => 'abc-123', 'name' => 'RC-1-1051'], 201)]);

        $voucher = $this->vouchers($http)->create($this->minimalVoucherData(), idempotencyKey: 'voucherorder1001');

        $this->assertSame('abc-123', $voucher->id);
        $http->assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('Idempotency-Key', 'voucherorder1001'));
    }

    public function test_find_requests_the_given_id(): void
    {
        $http = $this->fakeHttp();
        $http->fake(['https://api.siigo.test/v1/vouchers/abc-123' => $http->response(['id' => 'abc-123'], 200)]);

        $voucher = $this->vouchers($http)->find('abc-123');

        $this->assertSame('abc-123', $voucher->id);
    }

    public function test_all_sends_only_the_filters_that_were_given(): void
    {
        $http = $this->fakeHttp();
        $http->fake(['https://api.siigo.test/v1/vouchers*' => $http->response(['results' => []], 200)]);

        $this->vouchers($http)->all();

        $http->assertSent(fn (Request $request): bool => $request->url() === 'https://api.siigo.test/v1/vouchers?page=1&page_size=25');
    }

    private function minimalVoucherData(): VoucherData
    {
        return new VoucherData(
            document: new DocumentRef(28355),
            date: '2025-01-12',
            type: VoucherType::AdvancePayment,
            customer: new CustomerRef('109048401'),
            payment: new Payment(5638, 10000),
        );
    }

    private function fakeHttp(): HttpFactory
    {
        $http = new HttpFactory;
        $http->fake(['https://api.siigo.test/auth' => $http->response(['access_token' => 'jwt-value', 'expires_in' => 86400], 200)]);

        return $http;
    }

    private function vouchers(HttpFactory $http): Vouchers
    {
        $config = new ClientConfiguration(
            baseUrl: 'https://api.siigo.test',
            partnerId: 'TestingPartner',
            connectTimeout: 5.0,
            timeout: 15.0,
        );

        $app = new Application;
        $app['config'] = new ConfigRepository(['cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]]]);
        $tokens = new CacheTokenRepository(new CacheManager($app));

        $auth = new AuthenticationManager($http, new AuthCredentials('user@example.com', 'secret-key'), $config, $tokens);
        $client = new Client($http, $auth, $config);

        return new Vouchers($client);
    }
}
