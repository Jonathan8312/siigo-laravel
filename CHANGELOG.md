# Changelog

Todos los cambios relevantes de este paquete se documentan en este archivo.

El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el
proyecto se adhiere a [Versionado Semántico](https://semver.org/lang/es/).

## [Sin publicar]

## [0.2.0] - 2026-12-23

Actualiza con `composer require jonathan8312/siigo-laravel:^0.2`. Incluye correcciones de
seguridad: se recomienda actualizar a quien use cualquier versión `0.1.x`.

**Cambio de comportamiento:** un identificador no válido ahora lanza `InvalidArgumentException`.
Los identificadores que entrega Siigo no se ven afectados.

### Añadido

- `$siigo->vouchers()`: recibos de caja (`create`, `find`, `all`) para abonos a facturas, con
  retenciones como ReteICA y descuentos, y para anticipos. Ver `docs/vouchers.md`.
- `$siigo->catalogs()->expenses()`: conceptos de descuento para los recibos de caja.

### Corregido

- Los timeouts menores de un segundo ya no se truncan a `0` (sin límite).
- Las retenciones de facturas y notas crédito se envían como `[{"id": 1280}]`. Antes se enviaba
  `[1280]` y Siigo rechazaba la petición con `invalid_type`. No requiere cambios en tu código:
  `retentions` sigue siendo `list<int>`.

### Seguridad

- Los identificadores que se pasan a `find`, `update`, `delete` y demás métodos se validan y
  codifican antes de formar la URL. Un id vacío, `.`, `..` o que contenga `/`, `\`, `?`, `#` o
  caracteres de control lanza `InvalidArgumentException` sin enviar la petición.

## [0.1.2] - 2026-12-23

Versión de compatibilidad total con `0.1.1`: el parámetro nuevo es opcional y no
requiere cambios en tu código. Actualiza con
`composer update jonathan8312/siigo-laravel`.

### Añadido

- `InvoiceItem` admite el parámetro opcional `taxedPrice` (precio unitario con
  impuestos incluidos), que se envía a Siigo como `taxed_price`. Cuando se envía,
  Siigo lo usa en lugar de `price` y calcula la base y el impuesto. `price` sigue
  siendo obligatorio.
- `CreditNoteItem` admite el mismo parámetro opcional `taxedPrice`, de modo que la
  nota crédito se calcula igual que la factura.
- Documentado que `taxed_price` admite como máximo 2 decimales (Siigo rechaza más
  con `invalid_amount`) y verificado contra el sandbox de Siigo: totales exactos
  en facturas y notas crédito.

### Documentación

- Ejemplo de `taxedPrice` en `docs/invoices.md` y `docs/credit-notes.md`: máximo 2
  decimales, pago igual a la suma de `round(cantidad × taxedPrice, 2)` por línea y
  reparto en dos líneas cuando el precio unitario no divide exacto (por ejemplo
  10000 entre 3).
- `docs/known-issues.md`: `taxed_price` rechaza más de 2 decimales
  (`invalid_amount`); Siigo trunca el total calculado desde un `price` con muchos
  decimales (origen típico de desfases de un centavo); el ejemplo de Siigo para
  notas crédito incluye `taxed_price` aunque su tabla de campos no lo describe.
- README: sección de precios con IVA incluido.
- `docs/testing.md`: aviso de usar `composer test` y no `phpunit` a secas.

## [0.1.1] - 2026-12-20

Versión de compatibilidad total con `0.1.0`: no requiere cambios en tu código.
Actualiza con `composer update jonathan8312/siigo-laravel`.

### Añadido

- `InvoiceItem` admite items de obsequio mediante los parámetros opcionales
  `taxBase` y `taxpayer`, que se envían a Siigo como `tax_base` y `taxpayer`.
- Enum `InvoiceTaxpayer` (`Company` / `Customer`) para indicar quién asume el
  impuesto cuando el precio del item es 0. Ver `docs/invoices.md`.

### Corregido

- `IdempotencyKey` aceptaba por error claves con un salto de línea final
  (por ejemplo `"order1001\n"`). Ahora se rechazan en el SDK con
  `InvalidArgumentException`, en vez de recibir `invalid_idempotency_key` desde
  la API de Siigo.

### Pruebas

- Nuevas pruebas de casos límite para la validación de claves de idempotencia
  y corrección de un `assertSame` siempre verdadero en `CatalogCacheTest` que
  hacía fallar PHPStan en el CI.

## [0.1.0]

Primera versión publicada: autenticación, facturas, notas crédito, clientes,
productos, recibos de pago y catálogos con caché por compañía.

[0.1.2]: https://github.com/Jonathan8312/siigo-laravel/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/Jonathan8312/siigo-laravel/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/Jonathan8312/siigo-laravel/releases/tag/v0.1.0
