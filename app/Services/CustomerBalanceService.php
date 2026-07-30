<?php

namespace App\Services;

use App\Models\Contact;
use Illuminate\Support\Facades\DB;

class CustomerBalanceService
{
    public function incrementBalance(int $contactId, float $amount): void
    {
        Contact::where('id', $contactId)->increment('balance', $amount);
    }

    public function decrementBalance(int $contactId, float $amount): void
    {
        Contact::where('id', $contactId)->decrement('balance', $amount);
    }

    public function syncBalanceFromTransactions(Sale $sale): void
    {
        foreach ($sale->transactions as $transaction) {
            if (in_array($transaction->payment_method, ['Account', 'Credit'])) {
                $this->incrementBalance($sale->contact_id, $transaction->amount);
            }
        }
    }

    public function removeCashTransactionLog(int $transactionId): void
    {
        CashLog::where('reference_id', $transactionId)->where('source', 'sales')->delete();
    }
}