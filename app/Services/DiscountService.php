<?php

namespace App\Services;

use App\Models\Charge;

class DiscountService
{
    public function getDefaultCharges(): array
    {
        return Charge::where('is_active', true)
            ->where('is_default', true)
            ->get()
            ->map(function ($charge) {
                return [
                    'id' => $charge->id,
                    'name' => $charge->name,
                    'charge_type' => $charge->charge_type,
                    'rate_value' => $charge->rate_value,
                    'rate_type' => $charge->rate_type,
                    'is_active' => $charge->is_active,
                ];
            })
            ->toArray();
    }

    public function calculateChargeAmount(object $charge, float $cartTotal, float $discount): float
    {
        if ($charge->rate_type === 'percentage') {
            return (max(0, $cartTotal - $discount) * $charge->rate_value) / 100;
        }
        return (float) $charge->rate_value;
    }

    public function calculateTotalCharges(array $charges, float $cartTotal, float $discount): float
    {
        $total = 0;
        foreach ($charges as $charge) {
            $total += $this->calculateChargeAmount($charge, $cartTotal, $discount);
        }
        return $total;
    }
}