<?php

namespace App\Services;

use App\Models\CashLog;
use App\Models\Contact;
use App\Models\Purchase;
use App\Models\PurchaseTransaction;
use App\Models\Sale;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionService
{
    public function storeCustomerTransaction(array $data)
    {
        $amount = $data['amount'];
        $paymentMethod = $data['payment_method'];
        $transactionDate = $data['transaction_date'];
        $note = $data['note'] ?? null;
        $contactId = $data['contact_id'];
        $saleID = $data['transaction_id'] ?? null;
        $storeId = $data['store_id'];

        $transactionData = [
            'sales_id' => $saleID,
            'store_id' => $storeId,
            'contact_id' => $contactId,
            'transaction_date' => $transactionDate,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'note' => $note,
            'transaction_type' => 'account',
        ];

        DB::beginTransaction();
        try {
            $contact = Contact::findOrFail($contactId);
            $user = Auth::user();

            $transactionData['transaction_type'] = 'account';
            if ($paymentMethod == 'Account' && $saleID) {
                $transactionData['transaction_type'] = 'sale';
            } elseif ($paymentMethod != 'Account' && $saleID) {
                $transactionData['transaction_type'] = 'sale';
                $contact->incrementBalance($amount, $user);
            } else {
                $contact->incrementBalance($amount, $user);
            }

            $parentTransaction = Transaction::create($transactionData);

            if ($saleID) {
                $sale = Sale::where('id', $saleID)->first();
                if ($sale) {
                    $sale->increment('amount_received', $amount);

                    if ($sale->amount_received >= $sale->total_amount) {
                        $sale->status = 'completed';
                        $sale->payment_status = 'completed';
                    }

                    $sale->save();
                }
            } else {
                $pendingSales = Sale::where('contact_id', $contactId)
                    ->whereRaw('total_amount > amount_received')
                    ->orderBy('sale_date', 'asc')
                    ->get();

                $pendingSalesBalance = $pendingSales->sum(function ($sale) {
                    return $sale->total_amount - $sale->amount_received;
                });

                $contactBalance = $contact->balance - $amount;
                $pendingSalesBalance = -$pendingSalesBalance;

                $openingBalance = $contactBalance - $pendingSalesBalance;
                $remainingAmount = $amount + $openingBalance;

                foreach ($pendingSales as $sale) {
                    if ($remainingAmount <= 0) {
                        break;
                    }

                    $salePendingAmount = $sale->total_amount - $sale->amount_received;
                    $allocationAmount = min($remainingAmount, $salePendingAmount);
                    $sale->increment('amount_received', $allocationAmount);

                    if ($sale->amount_received >= $sale->total_amount) {
                        $sale->status = 'completed';
                        $sale->payment_status = 'completed';
                    } else {
                        $sale->payment_status = 'pending';
                    }

                    $sale->save();

                    Transaction::create([
                        'sales_id' => $sale->id,
                        'store_id' => $storeId,
                        'contact_id' => $contactId,
                        'transaction_date' => $transactionDate,
                        'amount' => $allocationAmount,
                        'payment_method' => 'Account',
                        'note' => $note,
                        'transaction_type' => 'sale',
                        'parent_id' => $parentTransaction->id,
                    ]);

                    $remainingAmount -= $allocationAmount;
                }
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    public function storeVendorTransaction(array $data)
    {
        $amount = $data['amount'];
        $paymentMethod = $data['payment_method'];
        $transactionDate = $data['transaction_date'];
        $note = $data['note'] ?? null;
        $contactId = $data['contact_id'];
        $purchaseID = $data['transaction_id'] ?? null;
        $storeId = $data['store_id'];

        $transactionData = [
            'purchase_id' => $purchaseID,
            'store_id' => $storeId,
            'contact_id' => $contactId,
            'transaction_date' => $transactionDate,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'note' => $note,
        ];

        DB::beginTransaction();
        try {
            $contact = Contact::findOrFail($contactId);
            $user = Auth::user();

            $transactionData['transaction_type'] = 'account';
            if ($paymentMethod == 'Account' && $purchaseID) {
                $transactionData['transaction_type'] = 'purchase';
            } elseif ($paymentMethod != 'Account' && $purchaseID) {
                $transactionData['transaction_type'] = 'purchase';
                $contact->incrementBalance($amount, $user);
            } else {
                $contact->incrementBalance($amount, $user);
            }

            $parentTransaction = PurchaseTransaction::create($transactionData);

            if ($purchaseID) {
                $purchase = Purchase::where('id', $purchaseID)->first();
                if ($purchase) {
                    $purchase->increment('amount_paid', $amount);

                    if ($purchase->amount_paid >= $purchase->total_amount) {
                        $purchase->status = 'completed';
                    }

                    $purchase->save();
                }
            } else {
                $pendingPurchases = Purchase::where('contact_id', $contactId)
                    ->whereRaw('total_amount > amount_paid')
                    ->orderBy('purchase_date', 'asc')
                    ->get();

                $pendingPurchaseBalance = $pendingPurchases->sum(function ($purchase) {
                    return $purchase->total_amount - $purchase->amount_paid;
                });

                $contactBalance = $contact->balance - $amount;
                $pendingPurchasesBalance = -$pendingPurchaseBalance;

                $openingBalance = $contactBalance - $pendingPurchasesBalance;
                $remainingAmount = $amount + $openingBalance;

                foreach ($pendingPurchases as $purchase) {
                    if ($remainingAmount <= 0) {
                        break;
                    }

                    $purchasePendingAmount = $purchase->total_amount - $purchase->amount_paid;
                    $allocationAmount = min($remainingAmount, $purchasePendingAmount);
                    $purchase->increment('amount_paid', $allocationAmount);

                    if ($purchase->amount_paid >= $purchase->total_amount) {
                        $purchase->status = 'completed';
                        $purchase->payment_status = 'completed';
                    } else {
                        $purchase->payment_status = 'pending';
                    }

                    $purchase->save();

                    PurchaseTransaction::create([
                        'purchase_id' => $purchase->id,
                        'store_id' => $storeId,
                        'contact_id' => $contactId,
                        'transaction_date' => $transactionDate,
                        'amount' => $allocationAmount,
                        'payment_method' => 'Account',
                        'note' => $note,
                        'transaction_type' => 'purchase',
                        'parent_id' => $parentTransaction->id,
                    ]);

                    $remainingAmount -= $allocationAmount;
                }
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    public function deletePayment(string $type, int $transactionId, $user)
    {
        if ($user->user_role != 'admin') {
            return ['success' => false, 'message' => 'You are not authorized to delete payment'];
        }

        $type = ($type === 'sales' || $type === 'sale') ? 'sales' : 'purchases';
        $query = ($type === 'sales') ? Transaction::query() : PurchaseTransaction::query();

        if ($query->where('id', $transactionId)->value('parent_id')) {
            return ['success' => false, 'message' => 'This payment have a parent transaction. Please delete the parent transaction first.'];
        }

        $transaction = $query->where('id', $transactionId)->first();

        DB::beginTransaction();
        try {
            if ($transaction->payment_method == 'Cash') {
                CashLog::where('source', $type)->where('reference_id', $transaction->id)->delete();
            }

            if ($transaction->payment_method !== 'Account') {
                $contact = Contact::findOrFail($transaction->contact_id);
                $contact->incrementBalance($transaction->amount * -1, $user);
            }

            $reference = ($type === 'sales') ? Sale::where('id', $transaction->sales_id)->first() : Purchase::where('id', $transaction->purchase_id)->first();
            if ($reference) {
                if ($type === 'sales') {
                    $reference->decrement('amount_received', $transaction->amount);
                } else {
                    $reference->decrement('amount_paid', $transaction->amount);
                }

                if ($reference->amount_received != $reference->total_amount) {
                    $reference->status = 'pending';
                    $reference->payment_status = 'pending';
                } else {
                    $reference->status = 'completed';
                    $reference->payment_status = 'completed';
                }
                $reference->save();
            }

            $child_transactions = ($type === 'sales') ? Transaction::where('parent_id', $transaction->id)->get() : PurchaseTransaction::where('parent_id', $transaction->id)->get();
            if ($child_transactions->count() > 0) {
                foreach ($child_transactions as $child) {
                    $reference = ($type === 'sales') ? Sale::where('id', $child->sales_id)->first() : Purchase::where('id', $child->purchase_id)->first();
                    if ($reference) {
                        if ($type === 'sales') {
                            $reference->decrement('amount_received', $child->amount);
                        } else {
                            $reference->decrement('amount_paid', $child->amount);
                        }

                        if ($reference->amount_received != $reference->total_amount) {
                            $reference->status = 'pending';
                            $reference->payment_status = 'pending';
                        } else {
                            $reference->status = 'completed';
                            $reference->payment_status = 'completed';
                        }
                        $reference->save();
                    }
                    $child->delete();
                }
            }

            $transaction->delete();

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Delete transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }

        DB::commit();

        return ['success' => true, 'message' => 'Payment has been deleted'];
    }
}