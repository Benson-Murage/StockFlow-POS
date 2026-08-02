# StockFlow-POS Eloquent Model Security Audit Report

## Summary

| Metric | Count |
|--------|-------|
| Total models examined | 37 |
| Models with mass assignment vulnerabilities | 10 |
| Models with sensitive fields not hidden | 8 |
| Models with missing casts (date/monetary) | 21 |
| Models with SQL injection issues | 0 |
| Models with weak password storage | 0 |
| Models with incorrect relationships | 0 |
| Models with hardcoded sensitive data | 0 |
| Models with missing validation rules | 37 (by design, Laravel convention) |
| Models with exposed accessor/mutator issues | 3 |
| Models with hidden field concerns | 1 |

---

## CRITICAL Issues

### 1. User.php — Privilege Escalation via `user_role` Mass Assignment
- **File:** `app/Models/User.php`
- **Line:** 29
- **Severity:** CRITICAL
- **Reason:** The `user_role` field is included in `$fillable`, allowing any user who can mass-assign a User model to set their own role to `admin` or `super-admin`, gaining full system access. The `is_active` field (line 30) similarly allows self-deactivation or reactivation of accounts.
- **Fix:** Remove `user_role` and `is_active` from `$fillable`. Use dedicated methods like `assignRole()` from Spatie's HasRoles trait and explicit authorization checks for role/status changes.

### 2. User.php — Store Association Manipulation via `store_id` Mass Assignment
- **File:** `app/Models/User.php`
- **Line:** 31
- **Severity:** CRITICAL
- **Reason:** The `store_id` field is in `$fillable`, allowing a user to change their store association through mass assignment. This could grant access to another store's data.
- **Fix:** Remove `store_id` from `$fillable`. Set store association through explicit, authorized controller logic only.

### 3. Product.php — Inventory Manipulation via `quantity` Mass Assignment
- **File:** `app/Models/Product.php`
- **Line:** 23
- **Severity:** CRITICAL
- **Reason:** The `quantity` field is in `$fillable`. Quantity should be managed exclusively through inventory transactions (InventoryTransaction/InventoryTransactionItem). Allowing direct mass assignment of `quantity` enables inventory manipulation — an attacker could set stock levels to any value.
- **Fix:** Remove `quantity` from `$fillable`. Compute quantity from inventory transactions or use a dedicated method with authorization checks.

### 4. Purchase.php — Profit Amount Manipulation via `profit_amount` Mass Assignment
- **File:** `app/Models/Purchase.php`
- **Line:** 27
- **Severity:** CRITICAL
- **Reason:** The `profit_amount` field is in `$fillable`. Profit should be calculated from purchase items and costs, not set directly. Allowing mass assignment of profit enables financial record manipulation.
- **Fix:** Remove `profit_amount` from `$fillable`. Compute it from related PurchaseItems and their costs/prices.

---

## HIGH Issues

### 5. User.php — Missing `email` in `$hidden`
- **File:** `app/Models/User.php`
- **Line:** 39-44
- **Severity:** HIGH
- **Reason:** While email is not as sensitive as a password, exposing it in API serialization alongside other user data increases the attack surface for phishing and social engineering. Consider whether email should be conditionally hidden based on the viewer's role.
- **Fix:** Evaluate whether `email` should be added to `$hidden` for non-admin API contexts. At minimum, ensure the API resource layer controls email exposure.

### 6. Product.php — `discount` Field Mass Assignable
- **File:** `app/Models/Product.php`
- **Line:** 29
- **Severity:** HIGH
- **Reason:** The `discount` field on a Product is in `$fillable`. Product-level discounts affect all sales of that product. Allowing mass assignment of this field means a user could modify product pricing/discounts without proper authorization, leading to revenue loss.
- **Fix:** Remove `discount` from `$fillable`. Discounts should be applied at the transaction/sale item level, not on the product itself.

### 7. Store.php — `current_sale_number` Mass Assignable
- **File:** `app/Models/Store.php`
- **Line:** 22
- **Severity:** HIGH
- **Reason:** The `current_sale_number` field is in `$fillable`. This is an internal counter used for invoice generation. Allowing it to be mass-assigned could enable invoice number manipulation, leading to duplicate or skipped invoice numbers.
- **Fix:** Remove `current_sale_number` from `$fillable`. This counter should only be incremented internally by the Sale model's boot method.

### 8. Contact.php — `balance` and `loyalty_points` Mass Assignable
- **File:** `app/Models/Contact.php`
- **Line:** 22-23
- **Severity:** HIGH
- **Reason:** Both `balance` (financial) and `loyalty_points` (rewards) are in `$fillable`. Direct mass assignment of these fields allows balance and point manipulation — an attacker could set their own balance to any value or drain loyalty points.
- **Fix:** Remove `balance` and `loyalty_points` from `$fillable`. Use dedicated methods (`incrementBalance()`, `addLoyaltyPoints()`) with proper authorization and audit logging.

### 9. Employee.php — `salary` and `balance` Mass Assignable
- **File:** `app/Models/Employee.php`
- **Line:** 21-22
- **Severity:** HIGH
- **Reason:** The `salary` and `balance` fields are in `$fillable`. These are sensitive financial fields. Mass assignment allows salary and balance manipulation, enabling an attacker to alter their own or another employee's financial records.
- **Fix:** Remove `salary` and `balance` from `$fillable`. Salary changes should go through a dedicated payroll process with authorization. Balance changes should use a dedicated method with audit logging.

### 10. Setting.php — `meta_value` Mass Assignable (Settings Manipulation)
- **File:** `app/Models/Setting.php`
- **Line:** 15
- **Severity:** HIGH
- **Reason:** The `meta_value` field is in `$fillable`. Since settings are stored as key-value pairs, an attacker with mass assignment access could modify critical application settings (e.g., modules, misc_settings) by changing the `meta_value` for any `meta_key`. This could enable/disable features, change business logic, or corrupt configuration.
- **Fix:** Remove `meta_value` from `$fillable` or implement strict authorization checks in the controller. Consider using a dedicated settings service that validates and restricts which settings can be modified by which roles.

### 11. Charge.php — `is_default` Mass Assignable
- **File:** `app/Models/Charge.php`
- **Line:** 19
- **Severity:** HIGH
- **Reason:** The `is_default` field is in `$fillable`. Setting a charge as default affects all new transactions that use default charges. An attacker could change the default charge to manipulate pricing for all transactions.
- **Fix:** Remove `is_default` from `$fillable`. Default charge changes should require explicit authorization and go through a dedicated method.

### 12. AuditLog.php — Audit Fields Mass Assignable (Log Spoofing)
- **File:** `app/Models/AuditLog.php`
- **Line:** 17-20
- **Severity:** HIGH
- **Reason:** The `ip_address`, `user_agent`, `url`, and `method` fields are in `$fillable`. These should be set server-side from the request context. If they are mass-assignable, an attacker could forge audit log entries to hide malicious activity or frame other users.
- **Fix:** Remove `ip_address`, `user_agent`, `url`, and `method` from `$fillable`. Set these fields server-side in the controller or middleware, not through mass assignment.

### 13. Sale.php — `created_by` and `deleted_by` Mass Assignable (Forgery)
- **File:** `app/Models/Sale.php`
- **Line:** 29-30
- **Severity:** HIGH
- **Reason:** The `created_by` and `deleted_by` fields are in `$fillable`. These should be set automatically by the system (via Userstamps trait or controller logic). Allowing mass assignment enables a user to forge who created or deleted a sale record.
- **Fix:** Remove `created_by` and `deleted_by` from `$fillable`. Use the Userstamps trait or set these fields explicitly in the controller with the authenticated user's ID.

### 14. Transaction.php — `sales_id` Naming Inconsistency
- **File:** `app/Models/Transaction.php`
- **Line:** 16
- **Severity:** HIGH
- **Reason:** The foreign key column is named `sales_id` (plural) instead of the conventional `sale_id` (singular). This is inconsistent with all other foreign keys in the codebase (e.g., `contact_id`, `store_id`, `purchase_id`). This inconsistency increases the risk of incorrect relationship definitions and bugs.
- **Fix:** Rename the column to `sale_id` via a migration, or update all references to use `sales_id` consistently. The relationship in `sale()` method on line 69 correctly specifies `sales_id` as the foreign key.

---

## MEDIUM Issues

### 15. Transaction.php — Missing `datetime` Cast for `transaction_date`
- **File:** `app/Models/Transaction.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `transaction_date` field has no cast defined. Without a `datetime` cast, Eloquent returns it as a raw string, making date comparisons and formatting unreliable.
- **Fix:** Add `'transaction_date' => 'datetime'` to the `$casts` array.

### 16. Transaction.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/Transaction.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `amount` field has no `decimal` cast. Without it, floating-point precision issues can occur with monetary values.
- **Fix:** Add `'amount' => 'decimal:2'` to the `$casts` array.

### 17. PurchaseTransaction.php — Missing `datetime` Cast for `transaction_date`
- **File:** `app/Models/PurchaseTransaction.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** Same issue as Transaction.php — `transaction_date` lacks a `datetime` cast.
- **Fix:** Add `'transaction_date' => 'datetime'` to the `$casts` array.

### 18. PurchaseTransaction.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/PurchaseTransaction.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `amount` field lacks a `decimal:2` cast, risking floating-point precision issues with monetary values.
- **Fix:** Add `'amount' => 'decimal:2'` to the `$casts` array.

### 19. Sale.php — Missing `datetime` Cast for `sale_date` and `sale_time`
- **File:** `app/Models/Sale.php`
- **Line:** 15-34
- **Severity:** MEDIUM
- **Reason:** The `sale_date` field lacks a `datetime` cast and `sale_time` lacks a `time` cast. This makes date-based filtering and comparison unreliable.
- **Fix:** Add `'sale_date' => 'datetime'` and `'sale_time' => 'time'` to the `$casts` array.

### 20. Sale.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/Sale.php`
- **Line:** 15-34
- **Severity:** MEDIUM
- **Reason:** The fields `total_amount`, `discount`, `amount_received`, `profit_amount`, and `total_charge_amount` lack `decimal:2` casts.
- **Fix:** Add `'total_amount' => 'decimal:2'`, `'discount' => 'decimal:2'`, `'amount_received' => 'decimal:2'`, `'profit_amount' => 'decimal:2'`, `'total_charge_amount' => 'decimal:2'` to `$casts`.

### 21. Purchase.php — Missing `datetime` Cast for `purchase_date`
- **File:** `app/Models/Purchase.php`
- **Line:** 16-28
- **Severity:** MEDIUM
- **Reason:** The `purchase_date` field lacks a `datetime` cast.
- **Fix:** Add `'purchase_date' => 'datetime'` to `$casts`.

### 22. Purchase.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/Purchase.php`
- **Line:** 16-28
- **Severity:** MEDIUM
- **Reason:** The fields `total_amount`, `discount`, `amount_paid`, and `profit_amount` lack `decimal:2` casts.
- **Fix:** Add appropriate `decimal:2` casts for all monetary fields in `$casts`.

### 23. Expense.php — Missing `datetime` Cast for `expense_date`
- **File:** `app/Models/Expense.php`
- **Line:** 19
- **Severity:** MEDIUM
- **Reason:** The `expense_date` field lacks a `datetime` cast.
- **Fix:** Add `'expense_date' => 'datetime'` to `$casts`.

### 24. Expense.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/Expense.php`
- **Line:** 19
- **Severity:** MEDIUM
- **Reason:** The `amount` field lacks a `decimal:2` cast.
- **Fix:** Add `'amount' => 'decimal:2'` to `$casts`.

### 25. InventoryTransaction.php — Missing `datetime` Cast for `transaction_date`
- **File:** `app/Models/InventoryTransaction.php`
- **Line:** 14-21
- **Severity:** MEDIUM
- **Reason:** The `transaction_date` field lacks a `datetime` cast.
- **Fix:** Add `'transaction_date' => 'datetime'` to `$casts`.

### 26. InventoryTransaction.php — Missing `decimal` Cast for `total`
- **File:** `app/Models/InventoryTransaction.php`
- **Line:** 14-21
- **Severity:** MEDIUM
- **Reason:** The `total` field lacks a `decimal:2` cast.
- **Fix:** Add `'total' => 'decimal:2'` to `$casts`.

### 27. InventoryTransactionItem.php — Missing `datetime` Cast for `transaction_date`
- **File:** `app/Models/InventoryTransactionItem.php`
- **Line:** 9-15
- **Severity:** MEDIUM
- **Reason:** The `transaction_date` field lacks a `datetime` cast.
- **Fix:** Add `'transaction_date' => 'datetime'` to `$casts`.

### 28. InventoryTransactionItem.php — Missing `decimal` Cast for `cost`
- **File:** `app/Models/InventoryTransactionItem.php`
- **Line:** 9-15
- **Severity:** MEDIUM
- **Reason:** The `cost` field lacks a `decimal:2` cast, risking floating-point precision issues.
- **Fix:** Add `'cost' => 'decimal:2'` to `$casts`.

### 29. PurchaseItem.php — Missing `datetime` Cast for `purchase_date`
- **File:** `app/Models/PurchaseItem.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `purchase_date` field lacks a `datetime` cast.
- **Fix:** Add `'purchase_date' => 'datetime'` to `$casts`.

### 30. PurchaseItem.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/PurchaseItem.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The fields `unit_price`, `unit_cost`, and `discount` lack `decimal:2` casts.
- **Fix:** Add appropriate `decimal:2` casts for all monetary fields in `$casts`.

### 31. SalaryRecord.php — Missing `date` Cast for `salary_date`
- **File:** `app/Models/SalaryRecord.php`
- **Line:** 16-29
- **Severity:** MEDIUM
- **Reason:** The `salary_date` field lacks a `date` cast.
- **Fix:** Add `'salary_date' => 'date'` to `$casts`.

### 32. SalaryRecord.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/SalaryRecord.php`
- **Line:** 16-29
- **Severity:** MEDIUM
- **Reason:** The fields `basic_salary`, `allowances`, `deductions`, `gross_salary`, and `net_salary` lack `decimal:2` casts.
- **Fix:** Add `'basic_salary' => 'decimal:2'`, `'allowances' => 'decimal:2'`, `'deductions' => 'decimal:2'`, `'gross_salary' => 'decimal:2'`, `'net_salary' => 'decimal:2'` to `$casts`.

### 33. Cheque.php — Missing `date` Casts for Date Fields
- **File:** `app/Models/Cheque.php`
- **Line:** 14-26
- **Severity:** MEDIUM
- **Reason:** The `cheque_date` and `issued_date` fields lack `date` casts.
- **Fix:** Add `'cheque_date' => 'date'` and `'issued_date' => 'date'` to `$casts`.

### 34. Cheque.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/Cheque.php`
- **Line:** 14-26
- **Severity:** MEDIUM
- **Reason:** The `amount` field lacks a `decimal:2` cast.
- **Fix:** Add `'amount' => 'decimal:2'` to `$casts`.

### 35. CashLog.php — Missing `datetime` Cast for `transaction_date`
- **File:** `app/Models/CashLog.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `transaction_date` field lacks a `datetime` cast.
- **Fix:** Add `'transaction_date' => 'datetime'` to `$casts`.

### 36. CashLog.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/CashLog.php`
- **Line:** 16-26
- **Severity:** MEDIUM
- **Reason:** The `amount` field lacks a `decimal:2` cast.
- **Fix:** Add `'amount' => 'decimal:2'` to `$casts`.

### 37. EmployeeBalanceLog.php — Missing `date` Cast for `log_date`
- **File:** `app/Models/EmployeeBalanceLog.php`
- **Line:** 14-21
- **Severity:** MEDIUM
- **Reason:** The `log_date` field lacks a `date` cast.
- **Fix:** Add `'log_date' => 'date'` to `$casts`.

### 38. EmployeeBalanceLog.php — Missing `decimal` Cast for `amount`
- **File:** `app/Models/EmployeeBalanceLog.php`
- **Line:** 14-21
- **Severity:** MEDIUM
- **Reason:** The `amount` field lacks a `decimal:2` cast.
- **Fix:** Add `'amount' => 'decimal:2'` to `$casts`.

### 39. InventoryItem.php — Missing `decimal` Cast for `cost`
- **File:** `app/Models/InventoryItem.php`
- **Line:** 14-21
- **Severity:** MEDIUM
- **Reason:** The `cost` field lacks a `decimal:2` cast.
- **Fix:** Add `'cost' => 'decimal:2'` to `$casts`.

### 40. ProductBatch.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/ProductBatch.php`
- **Line:** 16-27
- **Severity:** MEDIUM
- **Reason:** The fields `cost`, `price`, `discount`, and `discount_percentage` lack `decimal:2` casts.
- **Fix:** Add `'cost' => 'decimal:2'`, `'price' => 'decimal:2'`, `'discount' => 'decimal:2'`, `'discount_percentage' => 'decimal:2'` to `$casts`.

### 41. ProductStock.php — Missing `integer` Cast for `quantity`
- **File:** `app/Models/ProductStock.php`
- **Line:** 16-21
- **Severity:** MEDIUM
- **Reason:** The `quantity` field lacks an `integer` cast, which could lead to unexpected string-to-integer coercion issues.
- **Fix:** Add `'quantity' => 'integer'` to `$casts`.

### 42. Contact.php — Missing `decimal` Cast for `balance`
- **File:** `app/Models/Contact.php`
- **Line:** 17-26
- **Severity:** MEDIUM
- **Reason:** The `balance` field lacks a `decimal:2` cast.
- **Fix:** Add `'balance' => 'decimal:2'` to `$casts`.

### 43. Contact.php — Missing `integer` Cast for `loyalty_points`
- **File:** `app/Models/Contact.php`
- **Line:** 17-26
- **Severity:** MEDIUM
- **Reason:** The `loyalty_points` field lacks an `integer` cast.
- **Fix:** Add `'loyalty_points' => 'integer'` to `$casts`.

### 44. Employee.php — Missing `decimal` Cast for `salary`
- **File:** `app/Models/Employee.php`
- **Line:** 16-29
- **Severity:** MEDIUM
- **Reason:** The `salary` field lacks a `decimal:2` cast.
- **Fix:** Add `'salary' => 'decimal:2'` to `$casts`.

### 45. Employee.php — Missing `decimal` Cast for `balance`
- **File:** `app/Models/Employee.php`
- **Line:** 16-29
- **Severity:** MEDIUM
- **Reason:** The `balance` field lacks a `decimal:2` cast.
- **Fix:** Add `'balance' => 'decimal:2'` to `$casts`.

### 46. Quotation.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/Quotation.php`
- **Line:** 14-28
- **Severity:** MEDIUM
- **Reason:** The fields `total_amount` and `discount` lack `decimal:2` casts.
- **Fix:** Add `'total_amount' => 'decimal:2'` and `'discount' => 'decimal:2'` to `$casts`.

### 47. QuotationItem.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/QuotationItem.php`
- **Line:** 9-24
- **Severity:** MEDIUM
- **Reason:** The fields `unit_price`, `unit_cost`, `discount`, `rate_value`, and `base_amount` lack `decimal:2` casts.
- **Fix:** Add appropriate `decimal:2` casts for all monetary fields in `$casts`.

### 48. SaleItem.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/SaleItem.php`
- **Line:** 16-38
- **Severity:** MEDIUM
- **Reason:** The fields `unit_price`, `unit_cost`, `discount`, `flat_discount`, `rate_value`, `base_amount` lack `decimal:2` casts.
- **Fix:** Add appropriate `decimal:2` casts for all monetary fields in `$casts`.

### 49. ReloadAndBillMeta.php — Missing `decimal` Casts for Monetary Fields
- **File:** `app/Models/ReloadAndBillMeta.php`
- **Line:** 9-16
- **Severity:** MEDIUM
- **Reason:** The fields `commission` and `additional_commission` lack `decimal:2` casts.
- **Fix:** Add `'commission' => 'decimal:2'` and `'additional_commission' => 'decimal:2'` to `$casts`.

### 50. MpesaPayment.php — `payload` Field Mass Assignable and Exposed
- **File:** `app/Models/MpesaPayment.php`
- **Line:** 21
- **Severity:** MEDIUM
- **Reason:** The `payload` field is in `$fillable` and is cast as `array`. This field likely contains sensitive M-Pesa API response data (checkout request IDs, result codes, phone numbers). Mass-assignable payload fields allow injection of arbitrary data, and the field is serialized in API responses, potentially exposing sensitive payment information.
- **Fix:** Remove `payload` from `$fillable`. If it must be set programmatically, use a dedicated method. Consider adding `payload` to `$hidden` to prevent exposure in API serialization.

---

## LOW Issues

### 51. Sale.php — Redundant `items()` and `saleItems()` Relationships
- **File:** `app/Models/Sale.php`
- **Line:** 74-82
- **Severity:** LOW
- **Reason:** Both `items()` and `saleItems()` return the exact same `hasMany(SaleItem::class)` relationship. This is redundant and confusing for developers.
- **Fix:** Remove the `items()` method and use `saleItems()` consistently throughout the codebase, or vice versa.

### 52. Quotation.php — Redundant `items()` and `quotationItems()` Relationships
- **File:** `app/Models/Quotation.php`
- **Line:** 40-48
- **Severity:** LOW
- **Reason:** Both `items()` and `quotationItems()` return the exact same `hasMany(QuotationItem::class)` relationship.
- **Fix:** Remove the `items()` method and use `quotationItems()` consistently, or vice versa.

### 53. Store.php — `scopeForCurrentUser` Missing Null Check on `Auth::user()`
- **File:** `app/Models/Store.php`
- **Line:** 27
- **Severity:** LOW
- **Reason:** `Auth::user()` is called without a null check. If no user is authenticated, this will throw a `NullReferenceException` (or equivalent PHP error).
- **Fix:** Add a null check: `if (Auth::user() && (Auth::user()->user_role === 'admin' || ...))`.

### 54. Userstamps Trait — Missing `updated_by` on Update
- **File:** `app/Traits\Userstamps.php`
- **Line:** 9-14
- **Severity:** LOW
- **Reason:** The trait only sets `created_by` on creating but does not set `updated_by` on updating. Models using this trait (most of them) will have `updated_by` as null on updates.
- **Fix:** Add a `booted()` or `updating` event to set `updated_by = Auth::id()` on model updates.

### 55. SalaryRecord.php — Accessors Cause N+1 Query Problems
- **File:** `app/Models/SalaryRecord.php`
- **Line:** 76-91
- **Severity:** LOW
- **Reason:** `getTotalAdjustmentsAttribute()` and `getAdjustedNetSalaryAttribute()` both query the database via `$this->adjustments()`. When serializing multiple SalaryRecord models, each accessor triggers a separate query, causing N+1 performance issues.
- **Fix:** Use eager loading (`with('adjustments')`) when querying SalaryRecord models, or cache the adjustment sum.

### 56. Employee.php — Accessors Cause N+1 Query Problems
- **File:** `app/Models/Employee.php`
- **Line:** 62-75
- **Severity:** LOW
- **Reason:** `getTotalSalaryPaidAttribute()` and `getLastSalaryDateAttribute()` both query the database via `$this->salaryRecords()`. Serializing multiple Employee models triggers N+1 queries.
- **Fix:** Use eager loading (`with('salaryRecords')`) when querying Employee models, or cache the computed values.

### 57. Contact.php — Accessors Cause N+1 Query Problems
- **File:** `app/Models/Contact.php`
- **Line:** 92-103
- **Severity:** LOW
- **Reason:** `getTotalSalesAttribute()` and `getTotalPurchasesAttribute()` both query the database via `$this->sales()` and `$this->purchases()`. Serializing multiple Contact models triggers N+1 queries.
- **Fix:** Use eager loading (`with('sales', 'purchases')`) when querying Contact models, or cache the computed values.

### 58. Contact.php — `addLoyaltyPoints` Penalty Type Logic Issue
- **File:** `app/Models/Contact.php`
- **Line:** 127-132
- **Severity:** LOW
- **Reason:** The `penalty` type is grouped with `redeem` (subtracting points), but penalties should likely be handled differently — they should deduct points without the user having previously earned them, or they should be tracked separately. The current logic could result in negative loyalty points if not for the `max(0, ...)` guard.
- **Fix:** Review the business logic for penalty type handling. Consider separating penalty handling from redemption, or document the intended behavior clearly.

### 59. Sale.php — `created_by` and `deleted_by` in `$fillable` Without Userstamps Trait
- **File:** `app/Models/Sale.php`
- **Line:** 15-34
- **Severity:** LOW
- **Reason:** Sale.php has `created_by` and `deleted_by` in `$fillable` but does not use the `Userstamps` trait. These fields must be set manually in controllers, which is error-prone and could lead to inconsistent audit data.
- **Fix:** Either add the `Userstamps` trait to Sale.php (if it supports SoftDeletes and has an `updated_by` equivalent), or remove `created_by`/`deleted_by` from `$fillable` and set them explicitly in the controller.

### 60. Quotation.php — `deleted_by` in `$fillable` Without SoftDeletes
- **File:** `app/Models/Quotation.php`
- **Line:** 14-28
- **Severity:** LOW
- **Reason:** Quotation.php has `deleted_by` in `$fillable` and uses SoftDeletes, but does not use the `Userstamps` trait. The `deleted_by` field is not automatically populated when a record is soft-deleted.
- **Fix:** Either add the `Userstamps` trait or set `deleted_by` explicitly in the controller when soft-deleting.

---

## Models with Mass Assignment Vulnerabilities (10)

| Model | Risky $fillable Fields |
|-------|----------------------|
| User.php | `user_role`, `is_active`, `store_id` |
| Product.php | `quantity`, `discount` |
| Purchase.php | `profit_amount` |
| Store.php | `current_sale_number` |
| Contact.php | `balance`, `loyalty_points` |
| Employee.php | `salary`, `balance` |
| Setting.php | `meta_value` |
| Charge.php | `is_default` |
| AuditLog.php | `ip_address`, `user_agent`, `url`, `method` |
| Sale.php | `created_by`, `deleted_by` |

## Models with Sensitive Fields Not Hidden (8)

| Model | Sensitive Fields |
|-------|-----------------|
| Employee.php | `salary`, `balance` |
| Contact.php | `balance`, `loyalty_points` |
| SalaryRecord.php | `basic_salary`, `allowances`, `deductions`, `gross_salary`, `net_salary` |
| Cheque.php | `amount` |
| MpesaPayment.php | `payload` |
| CashLog.php | `amount` |
| EmployeeBalanceLog.php | `amount` |
| InventoryItem.php | `cost` |

## Models with Missing Casts (21)

| Model | Missing Casts |
|-------|--------------|
| Transaction.php | `transaction_date` (datetime), `amount` (decimal:2) |
| PurchaseTransaction.php | `transaction_date` (datetime), `amount` (decimal:2) |
| Sale.php | `sale_date` (datetime), `sale_time` (time), `total_amount` (decimal:2), `discount` (decimal:2), `amount_received` (decimal:2), `profit_amount` (decimal:2), `total_charge_amount` (decimal:2) |
| Purchase.php | `purchase_date` (datetime), `total_amount` (decimal:2), `discount` (decimal:2), `amount_paid` (decimal:2), `profit_amount` (decimal:2) |
| Expense.php | `expense_date` (datetime), `amount` (decimal:2) |
| InventoryTransaction.php | `transaction_date` (datetime), `total` (decimal:2) |
| InventoryTransactionItem.php | `transaction_date` (datetime), `cost` (decimal:2) |
| PurchaseItem.php | `purchase_date` (datetime), `unit_price` (decimal:2), `unit_cost` (decimal:2), `discount` (decimal:2) |
| SalaryRecord.php | `salary_date` (date), `basic_salary` (decimal:2), `allowances` (decimal:2), `deductions` (decimal:2), `gross_salary` (decimal:2), `net_salary` (decimal:2) |
| Cheque.php | `cheque_date` (date), `issued_date` (date), `amount` (decimal:2) |
| CashLog.php | `transaction_date` (datetime), `amount` (decimal:2) |
| EmployeeBalanceLog.php | `log_date` (date), `amount` (decimal:2) |
| InventoryItem.php | `cost` (decimal:2) |
| ProductBatch.php | `cost` (decimal:2), `price` (decimal:2), `discount` (decimal:2), `discount_percentage` (decimal:2) |
| ProductStock.php | `quantity` (integer) |
| Contact.php | `balance` (decimal:2), `loyalty_points` (integer) |
| Employee.php | `salary` (decimal:2), `balance` (decimal:2) |
| Quotation.php | `total_amount` (decimal:2), `discount` (decimal:2) |
| QuotationItem.php | `unit_price` (decimal:2), `unit_cost` (decimal:2), `discount` (decimal:2), `rate_value` (decimal:2), `base_amount` (decimal:2) |
| SaleItem.php | `unit_price` (decimal:2), `unit_cost` (decimal:2), `discount` (decimal:2), `flat_discount` (decimal:2), `rate_value` (decimal:2), `base_amount` (decimal:2) |
| ReloadAndBillMeta.php | `commission` (decimal:2), `additional_commission` (decimal:2) |

## Models with Exposed Accessor/Mutator Issues (3)

| Model | Issue |
|-------|-------|
| SalaryRecord.php | `getTotalAdjustmentsAttribute()` and `getAdjustedNetSalaryAttribute()` trigger DB queries per model instance, causing N+1 when serializing collections |
| Employee.php | `getTotalSalaryPaidAttribute()` and `getLastSalaryDateAttribute()` trigger DB queries per model instance, causing N+1 |
| Contact.php | `getTotalSalesAttribute()` and `getTotalPurchasesAttribute()` trigger DB queries per model instance, causing N+1 |