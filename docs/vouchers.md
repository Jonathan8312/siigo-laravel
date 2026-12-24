# Vouchers (recibos de caja)

`/v1/vouchers` — registra el pago de un cliente: crear, listar y consultar. Siigo no documenta
edición, borrado ni anulación; un recibo creado por error se corrige desde Siigo Nube.

```php
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\CustomerRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\DocumentRef;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Due;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\Payment;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherData;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherItem;
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherTax;
use Jonathan8312\Siigo\Enums\VoucherType;
use Jonathan8312\Siigo\Siigo;

$siigo = app(Siigo::class);
```

## Las tres cifras de un pago

| Campo | Qué es |
|---|---|
| `items[].value` | Valor **bruto** que se abona al saldo de la factura. |
| `items[].taxes` / `items[].discounts` | Retenciones y descuentos que explican la parte que no entra en dinero. |
| `payment.value` | Dinero recibido: bruto menos retenciones y descuentos. |

Si las cifras no cuadran, Siigo responde `400 invalid_array` sobre `items`.

## ReteICA: en la factura o al pagar

Se registra en **un solo lugar**.

### En la factura

Si ya sabes que el cliente retiene, envíalo en `InvoiceData::$retentions`. El saldo queda neto
y el recibo paga ese saldo, sin repetir la retención.

```php
// Factura de 200.000 con retentions: [$reteicaId] de 8 por mil -> saldo 198.400
$voucher = $siigo->vouchers()->create(new VoucherData(
    document: new DocumentRef($tipoRc),          // catalogs()->documentTypes('RC')
    date: '2026-12-23',
    type: VoucherType::DebtPayment,
    customer: new CustomerRef('900123456'),
    payment: new Payment($formaPago, 198400),    // catalogs()->paymentTypes('RC')
    items: [new VoucherItem(due: new Due('FV-1', 68, 1), value: 198400)],
), idempotencyKey: 'voucherorder68');
```

### Al pagar

Si la factura se creó sin ReteICA y el cliente lo practica al pagar:

```php
// Factura de 100.000, ReteICA de 8 por mil
$voucher = $siigo->vouchers()->create(new VoucherData(
    document: new DocumentRef($tipoRc),
    date: '2026-12-23',
    type: VoucherType::DebtPayment,
    customer: new CustomerRef('900123456'),
    payment: new Payment($formaPago, 99200),
    items: [new VoucherItem(
        due: new Due('FV-1', 69, 1),
        value: 100000,
        taxes: [new VoucherTax(id: $reteicaId, base: 100000)],
    )],
));
```

El `id` sale de `catalogs()->taxes()` (registros con `type` igual a `ReteICA`). Su `percentage`
está expresado **por mil** (8 = 0,8 %). El SDK no calcula montos: `payment.value` lo calcula tu
aplicación.

La respuesta del recibo devuelve cada impuesto con `id`, `name` y `base`, sin el valor
calculado. Este flujo se verificó en sandbox con ReteICA; otras retenciones al pagar no se han
probado.

## Qué factura se paga (`Due`)

- `prefix`: el `name` de la factura sin el consecutivo (`FV-222-644` → `FV-222`). **No** uses
  el campo `prefix` de la factura.
- `consecutive`: el `number` de la factura.
- `quote`: número de la cuota.
- `date`: opcional.

La factura necesita saldo pendiente: debe haberse creado con una forma de pago a crédito. Un
abono parcial usa un `value` menor que el saldo.

## Descuentos

```php
use Jonathan8312\Siigo\DataTransferObjects\Vouchers\VoucherDiscount;

new VoucherItem(due: new Due('FV-1', 70, 1), value: 300000, discounts: [new VoucherDiscount($id, 1000)]);
// payment.value: 299000
```

El `id` sale de `catalogs()->expenses()`.

## Anticipos

`type: VoucherType::AdvancePayment`, sin `items`. `VoucherType::MiscIncome` (otros ingresos)
todavía no se puede crear con el SDK.

## Listar y consultar

```php
$page = $siigo->vouchers()->all(name: 'RC-1-2892');
$voucher = $siigo->vouchers()->find($id);
```

`all()` acepta también `createdStart`, `createdEnd`, `updatedStart` y `updatedEnd`.
`page_size` no siempre se respeta (ver [known-issues.md](known-issues.md)).
