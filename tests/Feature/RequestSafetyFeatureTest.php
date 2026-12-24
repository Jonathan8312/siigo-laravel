<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Jonathan8312\Siigo\Siigo;
use Jonathan8312\Siigo\Tests\TestCase;

final class RequestSafetyFeatureTest extends TestCase
{
    public function test_an_unsafe_id_never_sends_a_request(): void
    {
        Http::fake();
        $siigo = $this->app()->make(Siigo::class);

        $calls = [
            fn (string $id) => $siigo->customers()->delete($id),
            fn (string $id) => $siigo->products()->delete($id),
            fn (string $id) => $siigo->invoices()->delete($id),
            fn (string $id) => $siigo->invoices()->annul($id),
            fn (string $id) => $siigo->invoices()->pdf($id),
            fn (string $id) => $siigo->creditNotes()->find($id),
            fn (string $id) => $siigo->paymentReceipts()->delete($id),
            fn (string $id) => $siigo->vouchers()->find($id),
        ];

        foreach ($calls as $call) {
            try {
                $call('../customers/abc-123');
                $this->fail('Expected an InvalidArgumentException.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        Http::assertNothingSent();
    }

    public function test_sub_second_timeouts_are_not_truncated_to_no_limit(): void
    {
        config(['siigo.timeout' => 0.5, 'siigo.connect_timeout' => 0.25]);

        $sent = [];
        Http::fake(function ($request, array $options) use (&$sent) {
            $sent[] = [$options['timeout'], $options['connect_timeout']];

            return Http::response(['access_token' => 'jwt-value', 'expires_in' => 86400], 200);
        });

        $this->app()->make(Siigo::class)->invoices()->find('abc-123');

        // The login and the API call.
        $this->assertSame([[0.5, 0.25], [0.5, 0.25]], $sent);
    }
}
