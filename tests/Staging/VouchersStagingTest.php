<?php

declare(strict_types=1);

namespace Jonathan8312\Siigo\Tests\Staging;

use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Jonathan8312\Siigo\Auth\AuthCredentials;
use Jonathan8312\Siigo\Auth\AuthenticationManager;
use Jonathan8312\Siigo\Auth\CacheTokenRepository;
use Jonathan8312\Siigo\DataTransferObjects\Invoices\CustomerRef as InvoiceCustomerRef;
use Jonathan8312\Siigo\DataTransferObjects\Invoices\DocumentRef as InvoiceDocumentRef;
use Jonathan8312\Siigo\DataTransferObjects\Invoices\InvoiceData;
use Jonathan8312\Siigo\DataTransferObjects\Invoices\InvoiceItem;
use Jonathan8312\Siigo\DataTransferObjects\Invoices\InvoicePayment;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\CustomerRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\DocumentRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Due;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Payment;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherData;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherItem;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherTax;
use Jonathan8312\Siigo\Enums\VoucherType;
use Jonathan8312\Siigo\Exceptions\ValidationException;
use Jonathan8312\Siigo\Http\Client;
use Jonathan8312\Siigo\Http\ClientConfiguration;
use Jonathan8312\Siigo\Resources\Catalogs;
use Jonathan8312\Siigo\Resources\Customers;
use Jonathan8312\Siigo\Resources\Invoices;
use Jonathan8312\Siigo\Resources\Products;
use Jonathan8312\Siigo\Resources\Vouchers;

/**
 * End-to-end sales payment flow against the sandbox: two credit invoices
 * (no DIAN stamp, no mail), one with ReteICA on the invoice and one
 * with ReteICA practiced at payment time, each settled by a voucher.
 * Siigo documents no delete for vouchers, so these records remain in
 * the sandbox.
 */
final class VouchersStagingTest extends StagingTestCase
{
    private const MAX_DOCUMENT_TYPE_ATTEMPTS = 5;

    public function test_settles_invoices_with_reteica_on_the_invoice_and_at_payment_time(): void
    {
        $client = $this->client();
        $catalogs = new Catalogs($client);
        $invoices = new Invoices($client);
        $vouchers = new Vouchers($client);

        $reteIca = null;
        foreach ($catalogs->taxes() as $tax) {
            if ($tax->type === 'ReteICA' && $tax->active) {
                $reteIca = $tax;
                break;
            }
        }

        $invoiceTypes = [];
        foreach ($catalogs->documentTypes('FV') as $type) {
            if ($type->active && $type->automaticNumber && $type->electronicType === 'NoElectronic' && $type->reteica && ! $type->costCenterMandatory) {
                $invoiceTypes[] = $type;
            }
        }

        $voucherType = null;
        foreach ($catalogs->documentTypes('RC') as $type) {
            if ($type->active && $type->automaticNumber) {
                $voucherType = $type;
                break;
            }
        }

        $creditType = null;
        foreach ($catalogs->paymentTypes('FV') as $type) {
            if ($type->active && $type->dueDate) {
                $creditType = $type;
                break;
            }
        }

        $cashType = null;
        foreach ($catalogs->paymentTypes('RC') as $type) {
            if ($type->active && ! $type->dueDate) {
                $cashType = $type;
                break;
            }
        }

        $customers = (new Customers($client))->all(active: true, page: 1, pageSize: 1);
        $products = (new Products($client))->all(active: true, page: 1, pageSize: 1);
        $sellers = $catalogs->users(page: 1, pageSize: 1);

        if ($reteIca === null || $invoiceTypes === [] || $voucherType === null || $creditType === null || $cashType === null
            || $customers->items === [] || $products->items === [] || $sellers->items === []) {
            $this->markTestSkipped('Sandbox account is missing configuration required by this flow.');
        }

        $customer = $customers->items[0];
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d');
        // A random price avoids Siigo's duplicated_document rejection.
        $price = 1000 * random_int(100, 900);
        $withheld = $price * $reteIca->percentage / 1000;

        foreach ([true, false] as $onInvoice) {
            $due = $onInvoice ? $price - $withheld : $price;
            $invoice = null;

            foreach (array_slice($invoiceTypes, 0, self::MAX_DOCUMENT_TYPE_ATTEMPTS) as $type) {
                try {
                    $invoice = $invoices->create(new InvoiceData(
                        document: new InvoiceDocumentRef($type->id),
                        date: $today,
                        customer: new InvoiceCustomerRef($customer->identification, $customer->branchOffice),
                        seller: $sellers->items[0]->id,
                        items: [new InvoiceItem(code: $products->items[0]->code, quantity: 1, price: $price + ($onInvoice ? 0 : 1000))],
                        payments: [new InvoicePayment($creditType->id, $due + ($onInvoice ? 0 : 1000), $today)],
                        retentions: $onInvoice ? [$reteIca->id] : [],
                    ));
                    break;
                } catch (ValidationException $exception) {
                    if ($exception->errorCode() !== 'document_settings') {
                        throw $exception;
                    }
                }
            }

            if ($invoice === null || $invoice->name === null || $invoice->number === null) {
                $this->markTestIncomplete('No candidate FV document type accepted the invoice.');
            }

            $gross = $onInvoice ? $due : $price + 1000;
            $taxes = $onInvoice ? [] : [new VoucherTax($reteIca->id, $gross)];
            $received = $onInvoice ? $gross : $gross - $gross * $reteIca->percentage / 1000;

            $voucher = $vouchers->create(new VoucherData(
                document: new DocumentRef($voucherType->id),
                date: $today,
                type: VoucherType::DebtPayment,
                customer: new CustomerRef($customer->identification, $customer->branchOffice),
                payment: new Payment($cashType->id, round($received, 2)),
                items: [new VoucherItem(
                    due: new Due((string) preg_replace('/-\d+$/', '', $invoice->name), $invoice->number, 1, $today),
                    value: $gross,
                    taxes: $taxes,
                )],
            ), idempotencyKey: 'sdkvoucher'.random_int(100000, 999999));

            $this->assertSame($voucher->id, $vouchers->find($voucher->id)->id);
            $this->assertSame(0.0, $invoices->find($invoice->id)->balance);
        }
    }

    private function client(): Client
    {
        $credentials = new AuthCredentials(self::env('SIIGO_USERNAME'), self::env('SIIGO_ACCESS_KEY'));

        $config = new ClientConfiguration(
            baseUrl: self::envOrDefault('SIIGO_BASE_URL', 'https://api.siigo.com'),
            partnerId: self::envOrDefault('SIIGO_PARTNER_ID', 'TREBOLDEV'),
            connectTimeout: 5.0,
            timeout: 30.0,
        );

        $app = new Application;
        $app['config'] = new ConfigRepository(['cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]]]);
        $tokens = new CacheTokenRepository(new CacheManager($app));

        $auth = new AuthenticationManager(new HttpFactory, $credentials, $config, $tokens);

        return new Client(new HttpFactory, $auth, $config);
    }
}
