<?php

namespace App\Http\Controllers;

use App\Models\CashLog;
use App\Models\Employee;
use App\Models\SalaryAdjustment;
use App\Models\SalaryRecord;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class SalaryRecordController extends Controller
{
    public function getSalaries($filters)
    {
        $query = SalaryRecord::query();

        $query->select(
            'salary_records.id',
            'salary_records.employee_id',
            'employees.name as employee_name', // Join employees to fetch employee name
            'salary_records.salary_date',
            'salary_records.basic_salary',
            'salary_records.allowances',
            'salary_records.deductions',
            'salary_records.gross_salary',
            'salary_records.net_salary',
            'salary_records.salary_from',
            'salary_records.created_by',
            'salary_records.store_id',
            'stores.name as store_name' // Join stores to fetch store name
        )
            ->join('employees', 'salary_records.employee_id', '=', 'employees.id') // Join with employees table
            ->join('stores', 'salary_records.store_id', '=', 'stores.id') // Join with stores table
            ->orderBy('salary_records.salary_date', 'desc');

        // Apply filters if provided
        if (isset($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (isset($filters['store_id'])) {
            $query->where('salary_records.store_id', $filters['store_id']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('salary_date', [$filters['start_date'], $filters['end_date']]);
        }

        $perPage = $filters['per_page'] ?? 100;
        $results = $query->paginate($perPage);
        $results->appends($filters);

        return $results;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['employee_id', 'store_id', 'start_date', 'end_date']);
        $salaries = $this->getSalaries($filters);

        $employees = Employee::select('id', 'name')->get();
        $stores = Store::select('id', 'name')->get();

        return Inertia::render('Payroll/Payroll', [
            'salaries' => $salaries,
            'employees' => $employees,
            'stores' => $stores,
            'pageLabel' => 'Salaries',
        ]);
    }

    public function store(Request $request)
    {
        // Validate the incoming request data
        $validatedData = $request->validate([
            'employee_id' => 'required|exists:employees,id', // Assuming you have an employees table
            'salary_date' => 'required|date',
            'basic_salary' => 'required|numeric',
            'allowances' => 'nullable|numeric',
            'deductions' => 'nullable|numeric',
            'gross_salary' => 'nullable|numeric',
            'net_salary' => 'required|numeric',
            'salary_from' => 'required|string', // Change to appropriate validation
            'store_id' => 'required',
            'adjusts_balance' => 'required',
            'remarks' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {

            // Create a new salary record
            $salaryRecord = SalaryRecord::create($validatedData);

            if ($salaryRecord->salary_from == 'Cash Drawer') {
                CashLog::create([
                    'transaction_date' => $salaryRecord->salary_date,  // Use expense_date as transaction_date
                    'transaction_type' => 'cash_out',  // Set the transaction type as 'withdrawal'
                    'reference_id' => $salaryRecord->id,  // The ID of the expense as the reference
                    'amount' => $salaryRecord->net_salary * -1,  // Convert the amount to its opposite value (negative)
                    'source' => 'salary',  // Set source as 'expenses'
                    'description' => $request->employee_name,  // Copy the description
                    'store_id' => $salaryRecord->store_id,  // Store ID from expense
                ]);
            }

            if ($validatedData['adjusts_balance']) {
                $employee = Employee::find($validatedData['employee_id']);
                if ($employee) {
                    // Decrement the balance by the provided amount
                    $employee->decrement('balance', $salaryRecord->net_salary);
                }
            }

            DB::commit();

            return response()->json(['message' => 'Salary added successfully'], 200);
        } catch (\Exception $e) {
            // Rollback transaction in case of error
            DB::rollBack();

            Log::error('Transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return error response
            return response()->json(['error' => $e], 500);
        }
    }

    public function delete($id)
    {
        $salaryRecord = SalaryRecord::find($id);

        if (! $salaryRecord) {
            return response()->json(['message' => 'Salary record not found'], 404);
        }

        DB::beginTransaction();
        try {
            if ($salaryRecord->salary_from == 'Cash Drawer') {
                $cashLog = CashLog::where('reference_id', $salaryRecord->id)
                    ->where('source', 'salary')
                    ->first();

                if ($cashLog) {
                    $cashLog->delete();
                }
            }

            if ($salaryRecord->adjusts_balance) {
                $employee = Employee::find($salaryRecord->employee_id);
                if ($employee) {
                    $employee->increment('balance', $salaryRecord->net_salary);
                }
            }

            $salaryRecord->delete();

            DB::commit();

            return response()->json(['message' => 'Salary record and related CashLog deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function adjustments(Request $request, $id)
    {
        $salaryRecord = SalaryRecord::findOrFail($id);

        $adjustments = $salaryRecord->adjustments()
            ->with('creator')
            ->latest()
            ->paginate(50);

        return response()->json([
            'status' => 'success',
            'data' => $adjustments,
            'salary_record' => $salaryRecord,
        ], 200);
    }

    public function storeAdjustment(Request $request, $id)
    {
        $salaryRecord = SalaryRecord::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|string|in:bonus,deduction,reimbursement,penalty,adjustment',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $adjustment = $salaryRecord->adjustments()->create(array_merge(
                $validated,
                ['created_by' => auth()->id()]
            ));

            if ($validated['type'] === 'bonus' || $validated['type'] === 'reimbursement' || $validated['type'] === 'adjustment') {
                $salaryRecord->increment('net_salary', $validated['amount']);
            } elseif ($validated['type'] === 'deduction' || $validated['type'] === 'penalty') {
                $newNet = max(0, $salaryRecord->net_salary - $validated['amount']);
                $salaryRecord->update(['net_salary' => $newNet]);
            }

            if ($salaryRecord->adjusts_balance && ($validated['type'] === 'bonus' || $validated['type'] === 'adjustment')) {
                $employee = Employee::find($salaryRecord->employee_id);
                if ($employee) {
                    $employee->increment('balance', $validated['amount']);
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Adjustment added successfully',
                'data' => $adjustment,
                'new_net_salary' => $salaryRecord->fresh()->net_salary,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Adjustment transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateAdjustment(Request $request, $id)
    {
        $adjustment = SalaryAdjustment::findOrFail($id);
        $salaryRecord = $adjustment->salaryRecord;

        $validated = $request->validate([
            'type' => 'required|string|in:bonus,deduction,reimbursement,penalty,adjustment',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $oldAmount = $adjustment->amount;
            $oldType = $adjustment->type;

            $adjustment->update($validated);

            if ($oldType === 'deduction' || $oldType === 'penalty') {
                $salaryRecord->increment('net_salary', $oldAmount);
            } else {
                $salaryRecord->decrement('net_salary', $oldAmount);
            }

            if ($validated['type'] === 'deduction' || $validated['type'] === 'penalty') {
                $newNet = max(0, $salaryRecord->net_salary - $validated['amount']);
                $salaryRecord->update(['net_salary' => $newNet]);
            } else {
                $salaryRecord->increment('net_salary', $validated['amount']);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Adjustment updated successfully',
                'data' => $adjustment,
                'new_net_salary' => $salaryRecord->fresh()->net_salary,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Adjustment update failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroyAdjustment(Request $request, $id)
    {
        $adjustment = SalaryAdjustment::findOrFail($id);
        $salaryRecord = $adjustment->salaryRecord;

        DB::beginTransaction();
        try {
            if ($adjustment->type === 'deduction' || $adjustment->type === 'penalty') {
                $salaryRecord->increment('net_salary', $adjustment->amount);
            } else {
                $salaryRecord->decrement('net_salary', $adjustment->amount);
            }

            $adjustment->delete();

            DB::commit();

            return response()->json(['message' => 'Adjustment deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Adjustment deletion failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
