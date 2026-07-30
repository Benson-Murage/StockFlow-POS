<?php

namespace Tests\Unit\Services;

use App\Services\DiscountService;

uses(Tests\TestCase::class);

test('calculate charge amount with percentage rate', function () {
    $discountService = new DiscountService;
    $charge = new \stdClass;
    $charge->rate_type = 'percentage';
    $charge->rate_value = 10;

    expect($discountService->calculateChargeAmount($charge, 100.0, 0.0))->toBe(10.0);
});

test('calculate charge amount with fixed rate', function () {
    $discountService = new DiscountService;
    $charge = new \stdClass;
    $charge->rate_type = 'fixed';
    $charge->rate_value = 5.0;

    expect($discountService->calculateChargeAmount($charge, 100.0, 0.0))->toBe(5.0);
});

test('calculate charge amount with percentage applies discount base', function () {
    $discountService = new DiscountService;
    $charge = new \stdClass;
    $charge->rate_type = 'percentage';
    $charge->rate_value = 10;

    expect($discountService->calculateChargeAmount($charge, 100.0, 20.0))->toBe(8.0);
});

test('calculate total charges sums multiple charges', function () {
    $discountService = new DiscountService;
    $charges = [
        (object) ['rate_type' => 'fixed', 'rate_value' => 5.0],
        (object) ['rate_type' => 'percentage', 'rate_value' => 10],
    ];

    expect($discountService->calculateTotalCharges($charges, 100.0, 0.0))->toBe(15.0);
});

test('calculate total charges with discount', function () {
    $discountService = new DiscountService;
    $charges = [
        (object) ['rate_type' => 'percentage', 'rate_value' => 10],
    ];

    expect($discountService->calculateTotalCharges($charges, 100.0, 30.0))->toBe(7.0);
});

test('calculate total charges with empty charges', function () {
    $discountService = new DiscountService;

    expect($discountService->calculateTotalCharges([], 100.0, 0.0))->toBe(0.0);
});

test('calculate charge amount with zero cart total', function () {
    $discountService = new DiscountService;
    $charge = new \stdClass;
    $charge->rate_type = 'percentage';
    $charge->rate_value = 10;

    expect($discountService->calculateChargeAmount($charge, 0.0, 0.0))->toBe(0.0);
});

test('calculate charge amount with negative discount is clamped', function () {
    $discountService = new DiscountService;
    $charge = new \stdClass;
    $charge->rate_type = 'percentage';
    $charge->rate_value = 10;

    expect($discountService->calculateChargeAmount($charge, 100.0, -10.0))->toBe(11.0);
});
