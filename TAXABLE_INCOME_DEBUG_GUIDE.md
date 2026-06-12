# Taxable Income Calculation - Debug Guide

## Overview
Added comprehensive debugging to trace how taxable income is calculated in the `calculateEmployee` method of the PayrollAdminController.

## Files Modified
1. **PayrollAdminController.php** - Added logging at multiple steps
2. **GrossEarningService.php** - Logs gross earnings calculation
3. **TaxableSalaryService.php** - Logs taxable salary calculation

---

## How Taxable Income is Calculated

### Formula
```
TAXABLE SALARY = Gross Earnings + Taxable Allowances + Taxable Perquisites
```

### Step-by-Step Breakdown

#### **Step 1: Calculate Gross Earnings**
Location: `GrossEarningService::resolve()`

```
Gross = Basic + HRA + Non-Taxable Allowances + Non-Taxable Perquisites + Other Payments - LOP
```

**Components:**
- **Basic Salary**: From `salary_basic` table
- **HRA**: House Rent Allowance (auto-calculated if not set, based on city type)
- **Non-Taxable Allowances**: Sum of `salary_component` amounts where `is_taxable = false` AND `category = 'allowance'`
- **Non-Taxable Perquisites**: Sum of `assigned_amount` from `employee_perquisite_assignment` where both `taxable_old_regime` and `taxable_new_regime` are false
- **Other Payments**: Bonuses, incentives from `salary_other_payment` table
- **LOP Deduction**: Leave of Absence deduction from `salary_deduction` table

#### **Step 2: Get Taxable Components**
Location: `TaxableSalaryService::resolve()`

The service fetches:

**a) Taxable Allowances**
```sql
SELECT SUM(amount) FROM employee_salary_structure
WHERE employee_id = {employeeId}
  AND is_active = true
  AND salary_component.is_taxable = true
  AND salary_component.category = 'allowance'
```

**b) Taxable Perquisites**
- Uses `taxable_old_regime` column if employee has OLD tax regime
- Uses `taxable_new_regime` column if employee has NEW tax regime (default)

```sql
SELECT SUM(assigned_amount) FROM employee_perquisite_assignment
WHERE employee_id = {employeeId}
  AND is_active = true
  AND definition.{tax_regime_column} = true
```

#### **Step 3: Calculate Final Taxable Salary**
```
Taxable Salary = Gross Earnings + Taxable Allowances + Taxable Perquisites
```

---

## Debug Logging Output

### How to View Debug Logs

1. **Option 1: Tail the log file**
   ```bash
   cd C:\xampp\htdocs\NexwageHRMS
   tail -f storage/logs/laravel.log
   ```

2. **Option 2: View in VS Code Terminal**
   - Open terminal and run the above command

3. **Option 3: Use DebugBar (if enabled)**
   - Check `config/debugbar.php` - should be enabled in development

### Log Messages

When you call the `calculateEmployee` endpoint, you'll see logs like:

#### **1. Calculation Started**
```
📊 PAYROLL CALCULATION STARTED
- employee_id: 123
- month_year: June-2024
- company_id: 1
```

#### **2. Gross Earnings Calculation**
```
💰 GROSS EARNINGS CALCULATION DEBUG
- basic_salary: 50000.00
- hra: 10000.00
- hra_notes: Auto-calculated based on city type
- non_taxable_allowances: 5000.00
- non_taxable_perquisites: 0.00
- other_payments: 2000.00
- lop_deduction: 1000.00
- FINAL_GROSS_EARNINGS: 66000.00
- DETAILED_CALCULATION: 50000 + 10000 + 5000 + 0 + 2000 - 1000 = 66000
```

#### **3. Taxable Salary Calculation**
```
🔍 TAXABLE SALARY CALCULATION DEBUG
- tax_regime: new
- STEP_1_GROSS_EARNINGS: 66000.00
- STEP_2_TAXABLE_ALLOWANCES: 3000.00 (Dearness Allowance, Medical Allowance, etc.)
- STEP_3_TAXABLE_PERQUISITES: 500.00 (Company car, free housing, etc.)
- STEP_4_CALCULATION:
  formula: Gross + Taxable_Allowances + Taxable_Perquisites
  calculation: 66000 + 3000 + 500 = 69500
- FINAL_TAXABLE_SALARY: 69500.00
```

#### **4. Calculation Complete**
```
✅ PAYROLL CALCULATION COMPLETED
- gross_earning: 66000.00
- total_deductions: 15000.00
- taxable_salary: 69500.00
- net_pay: 51000.00
```

---

## Testing the Debug Output

### Via API Call
```bash
curl -X POST http://localhost:8000/api/payroll/admin/calculator/employee \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "employee_id": 123,
    "month_year": "June-2024"
  }'
```

### Via Form (Admin Dashboard)
1. Go to Payroll Admin → Calculator
2. Select an employee
3. Enter month/year
4. Click "Calculate"
5. Open browser DevTools → Console to see the calculation result
6. Check `storage/logs/laravel.log` for detailed debug logs

---

## Key Queries to Understand Data Flow

### Check if Employee has Taxable Allowances
```sql
SELECT sc.*, esc.amount 
FROM employee_salary_structure esc
JOIN salary_component sc ON sc.id = esc.salary_component_id
WHERE esc.employee_id = 123 
  AND esc.is_active = 1 
  AND sc.is_taxable = 1 
  AND sc.category = 'allowance';
```

### Check if Employee has Taxable Perquisites
```sql
SELECT pd.*, epa.assigned_amount 
FROM employee_perquisite_assignment epa
JOIN perquisite_definition pd ON pd.id = epa.perquisite_definition_id
WHERE epa.employee_id = 123 
  AND epa.is_active = 1 
  AND pd.taxable_new_regime = 1;
```

### Check Employee Tax Regime
```sql
SELECT id, first_name, last_name, tax_regime 
FROM employees 
WHERE id = 123;
```

### Check Gross Earnings Components
```sql
-- Basic Salary
SELECT * FROM salary_basic WHERE employee_id = 123;

-- HRA Details
SELECT * FROM salary_basic WHERE employee_id = 123;

-- Non-Taxable Allowances
SELECT SUM(esc.amount) 
FROM employee_salary_structure esc
JOIN salary_component sc ON sc.id = esc.salary_component_id
WHERE esc.employee_id = 123 
  AND esc.is_active = 1 
  AND sc.is_taxable = 0 
  AND sc.category = 'allowance';

-- Other Payments
SELECT * FROM salary_other_payment WHERE employee_id = 123 AND month_year = 'June-2024';

-- LOP Deductions
SELECT * FROM salary_deduction WHERE employee_id = 123 AND month_year = 'June-2024';
```

---

## Common Issues & Troubleshooting

### Issue 1: Taxable Salary = Gross Salary
**Cause**: No taxable allowances or perquisites defined
**Solution**: 
- Check if salary components are marked as `is_taxable = 1`
- Verify perquisites have the correct `taxable_new_regime` or `taxable_old_regime` flag

### Issue 2: Unexpected HRA Calculation
**Cause**: HRA might be auto-calculated based on city type
**Solution**:
- Check `salary_basic.hra_city_type` column
- Verify `SalaryBasic::suggestedMonthlyHra()` calculation logic

### Issue 3: LOP Not Being Applied
**Cause**: No entries in `salary_deduction` table
**Solution**:
- Check if attendance/leave is properly recorded
- Verify if `salary_deduction` entries are created for the month

### Issue 4: Different Tax Regimes Affecting Calculation
**Cause**: Employee has OLD tax regime but perquisites only marked for NEW regime (or vice versa)
**Solution**:
- Check `employees.tax_regime` column
- Ensure perquisites have both `taxable_old_regime` and `taxable_new_regime` flags set appropriately

---

## Removing Debug Logs

When you're done debugging, remove the `\Log::` statements from:

1. **TaxableSalaryService.php** - Remove the debug block after `$total = ...` line
2. **GrossEarningService.php** - Remove the debug block after `$total = ...` line
3. **PayrollAdminController.php** - Remove all `\Log::` statements from `calculateEmployee()` method

Or simply comment them out for future reference:
```php
// \Log::debug('🔍 TAXABLE SALARY CALCULATION DEBUG', [...]);
```

---

## Log Configuration

Logs are stored in: `storage/logs/laravel.log`

Configure logging in `config/logging.php`:
- Set `LOG_LEVEL` in `.env` to see different levels (debug, info, warning, error)
- For debugging: `LOG_LEVEL=debug`
- For production: `LOG_LEVEL=warning`

---

## Summary of Taxable Income Calculation

```
┌─────────────────────────────────────────────────────────────┐
│                                                               │
│  TAXABLE INCOME CALCULATION FLOW                            │
│                                                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │ 1. GROSS EARNINGS                                    │   │
│  │    = Basic + HRA + Non-Tax Allowances +              │   │
│  │      Non-Tax Perquisites + Other Payments - LOP      │   │
│  └──────────────────────────────────────────────────────┘   │
│                          ↓                                    │
│  ┌──────────────────────────────────────────────────────┐   │
│  │ 2. ADD TAXABLE COMPONENTS                            │   │
│  │    + Taxable Allowances (is_taxable = true)          │   │
│  │    + Taxable Perquisites (based on tax regime)       │   │
│  └──────────────────────────────────────────────────────┘   │
│                          ↓                                    │
│  ┌──────────────────────────────────────────────────────┐   │
│  │ 3. FINAL TAXABLE SALARY                              │   │
│  │    Used for Income Tax Calculation                   │   │
│  └──────────────────────────────────────────────────────┘   │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```
