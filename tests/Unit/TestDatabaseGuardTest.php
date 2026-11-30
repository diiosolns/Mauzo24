<?php

use Tests\TestCase;

test('the test-database guard refuses non-test databases', function (string $name) {
    expect(fn () => TestCase::assertSafeTestDatabase($name))->toThrow(RuntimeException::class);
})->with(['nizyxhmy_mauzo24', 'mauzo24', 'production', '']);

test('the test-database guard allows test databases', function (string $name) {
    TestCase::assertSafeTestDatabase($name);
    expect(true)->toBeTrue();
})->with([':memory:', 'mauzo_test', 'app_testing']);

test('the guard runs before RefreshDatabase (setUpTraits override is in place)', function () {
    $method = new ReflectionMethod(TestCase::class, 'setUpTraits');
    expect($method->getDeclaringClass()->getName())->toBe(TestCase::class);
});
