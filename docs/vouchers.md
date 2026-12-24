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

## Qué necesitas antes de crear un recibo

| Necesitas | Dónde se obtiene |
|---|---|
| Credenciales de la empresa | `SIIGO_USERNAME` y `SIIGO_ACCESS_KEY`, o `withCredentials()`. Ver [authentication.md](authentication.md). |
| ID del tipo de recibo | `catalogs()->documentTypes('RC')` |
| ID de la forma de pago | `catalogs()->paymentTypes('RC')` |
| Cliente activo en Siigo | `customers()`. Ver [customers.md](customers.md). |
| Factura con saldo (solo abonos) | `invoices()`: su `name`, `number` y `balance`. |
| ID del impuesto (solo si hay retención al pagar) | `catalogs()->taxes()` |
| ID del descuento (solo si hay descuento) | `catalogs()->expenses()` |
| Centro de costo (solo si el tipo de recibo lo exige) | `catalogs()->costCenters()` |

**Los IDs son propios de cada cuenta de Siigo.** No los dejes fijos en el código: consúltalos con
las credenciales de cada empresa y guarda los que cada una elija. Los números de los ejemplos
son ilustrativos.

## Parámetros

### `VoucherData`

| Parámetro | Tipo | ¿Obligatorio? | Notas |
|---|---|---|---|
| `document` | `DocumentRef` | Sí | ID del tipo de recibo. |
| `date` | `string` | Sí | Formato `yyyy-MM-dd`. |
| `type` | `VoucherType` | Sí | `DebtPayment` (abono) o `AdvancePayment` (anticipo). |
| `customer` | `CustomerRef` | Sí | `identification` y, opcional, `branchOffice` (por defecto `0`). |
| `payment` | `Payment` | Sí | `id` de la forma de pago y `value` recibido (máximo 2 decimales). |
| `items` | `list<VoucherItem>` | Solo en `DebtPayment` | No se envían en anticipos. |
| `number` | `int` | Según la cuenta | Si el tipo de recibo tiene `automaticNumber` en `false`. |
| `costCenter` | `int` | Según la cuenta | Si el tipo de recibo tiene `costCenterMandatory` en `true`. |
| `currency` | `Currency` | No | Solo moneda extranjera: `code` y `exchangeRate`. |
| `observations` | `string` | No | |

### `VoucherItem`

| Parámetro | Tipo | ¿Obligatorio? | Notas |
|---|---|---|---|
| `due` | `Due` | Sí | `prefix`, `consecutive` y `quote` obligatorios; `date` opcional. |
| `value` | `float` | Sí | Valor bruto que se abona. |
| `taxes` | `list<VoucherTax>` | No | Cada uno con `id` y `base`. |
| `discounts` | `list<VoucherDiscount>` | No | Cada uno con `id` y `value`. |

`create()` admite además `idempotencyKey`: opcional, de 1 a 30 caracteres alfanuméricos. Úsalo
para que un reintento no duplique el recibo.

El SDK no comprueba estas reglas de negocio antes de enviar; si falta un dato, Siigo responde
con un error que llega como `ValidationException`.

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
