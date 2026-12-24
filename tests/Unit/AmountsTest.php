<?php

declare(strict_types=1);

use Qopli\NmbrsAccountingApi\Exceptions\NmbrsAccountingException;

it('refuses an amount the service would refuse instead of rounding it', function (string $field, string $name, string $value): void {
    expect(fn () => salesLine([$field => $value]))->toThrow(NmbrsAccountingException::class, $name);
})->with([
    'three decimals'    => ['salesPrice', 'SalesPrice', '68.155'],
    'comma'             => ['salesPrice', 'SalesPrice', '68,15'],
    'thousands dot'     => ['salesPrice', 'SalesPrice', '1.234.56'],
    'exponent'          => ['salesPrice', 'SalesPrice', '1e3'],
    'trailing newline'  => ['salesPrice', 'SalesPrice', "68.15\n"],
    'empty'             => ['salesPrice', 'SalesPrice', ''],
    'thirteen digits'   => ['salesPrice', 'SalesPrice', '12345678901.23'],
    'quantity too fine' => ['quantity', 'ProductQuantity', '1.23456'],
    'vat percentage'    => ['vatPercentage', 'VATPercentage', '21%'],
    'line amount'       => ['lineAmount', 'LineAmount', '1.005'],
    'line vat amount'   => ['lineVatAmount', 'LineVATAmount', '1.005'],
]);

it('accepts four decimals on a quantity', function (): void {
    expect(salesLine(['quantity' => '-0.1234'])->quantity)->toBe('-0.1234');
});
