<?php

use App\Services\Finance\TransactionNumber;
use App\Support\Legacy\LegacyDate;
use App\Support\Legacy\LegacyMoney;
use App\Support\Legacy\LegacyStatus;
use App\Support\Legacy\TransactionTypes;

test('legacy money strings are parsed safely', function (mixed $in, float $out) {
    expect(LegacyMoney::parse($in))->toBe($out);
})->with([
    ['1,250.50', 1250.5],
    [' 1000 ', 1000.0],
    ['TZS 2,000', 2000.0],
    ['', 0.0],
    [null, 0.0],
    ['abc', 0.0],
    [99, 99.0],
    [12.345, 12.345],
]);

test('money cleanliness detection', function () {
    expect(LegacyMoney::isClean('1000'))->toBeTrue()
        ->and(LegacyMoney::isClean('1,000'))->toBeFalse()
        ->and(LegacyMoney::round('10.005'))->toBe(10.01);
});

test('legacy string dates are parsed in the formats found in the code base', function (string $in, ?string $expected) {
    $d = LegacyDate::parse($in);
    expect($d?->format('Y-m-d'))->toBe($expected);
})->with([
    ['2025-03-14', '2025-03-14'],
    ['2025-03-14 10:20:30', '2025-03-14'],
    ['2025-03-14T10:20', '2025-03-14'],
    ['14/03/2025', '2025-03-14'],
    ['0000-00-00 00:00:00', null],
    ['', null],
    ['not a date', null],
]);

test('transaction type aliases normalise', function () {
    expect(TransactionTypes::normalise('Income'))->toBe('sale')
        ->and(TransactionTypes::normalise('Sales'))->toBe('sale')
        ->and(TransactionTypes::normalise('Sale'))->toBe('sale')
        ->and(TransactionTypes::normalise('Purchases'))->toBe('purchase')
        ->and(TransactionTypes::normalise('Gift'))->toBeNull();
});

test('status helpers understand the legacy typo', function () {
    expect(LegacyStatus::isClosed('Clpsed'))->toBeTrue()->and(LegacyStatus::isClosed('Open'))->toBeFalse();
});

test('document numbers keep the legacy format', function () {
    expect(TransactionNumber::for(7))->toBe('24000007')->and(TransactionNumber::for(1234567))->toBe('241234567');
});
