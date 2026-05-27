# Payroll deduction calculations (NexwageHRMS)

## Formula

```
Total deduction = PF + PT + ESI + TDS + Loan + Late penalty + Other + (other structure deductions)
Net pay        = Gross earnings − Total deduction
```

Gross earnings come from active **employee salary structure** (earnings), variable pay, and unprocessed arrears (with LOP proration on fixed earnings).

---

## Employee ID = single source (SaaS)

`EmployeePayrollContextService` resolves everything from **`employee_id`**:

| Field | Resolution order |
|-------|------------------|
| **Basic salary** | Active structure `BASIC` → `salary_basics` (month) → `employees.basic_salary` |
| **PT state** | `professional_tax_state` → address `state` → work `location.state` → India state name match |
| **Metro / non-metro** | `hra_residence_city_type` → `salary_basics.hra_city_type` → city in `config/payroll.metro_cities` |
| **PF / ESI / tax regime** | Employee profile flags |

On batch run, empty PT/HRA fields are auto-synced on the employee record.

### APIs (admin + mobile)

| Endpoint | Use |
|----------|-----|
| `POST payroll/admin/calculate-employee` | Web admin AJAX – body: `employee_id`, optional `month_year` |
| `GET /api/v1/admin/payroll/employee-context?employee_id=` | Context only |
| `POST /api/v1/admin/payroll/calculate-deductions` | Full preview (dry-run) |
| `GET /api/v1/employee/payroll/salary-preview` | ESS – logged-in employee |

---

## Files and roles

| File | Role |
|------|------|
| `app/Services/Payroll/EmployeePayrollContextService.php` | **Auto-resolve** basic, state, HRA from employee ID |
| `app/Services/Payroll/DeductionCalculationService.php` | **Main engine** – builds all deduction lines and total |
| `app/Services/Payroll/StatutoryService.php` | PF, ESI, PT formulas and employer contributions |
| `app/Services/Payroll/PayrollService.php` | Batch payroll – earnings, calls deduction service, saves `payroll_batch_items` |
| `app/Services/Payroll/TaxService.php` | Monthly TDS from projected annual income |
| `app/Services/Payroll/LoanService.php` | Active loan EMI recovery |
| `config/payroll.php` | Default PT by state, late penalty default, other deduction codes |
| `database/migrations/2026_05_22_100000_add_payroll_statutory_flags_to_employees_table.php` | `pf_enabled`, `esi_enabled` on employees |
| `resources/views/employee/partials/statutory_payroll_fields.blade.php` | Create/edit employee statutory UI |
| `app/Http/Controllers/PTSlabController.php` | Company PT slab CRUD |
| `resources/views/settings/payroll/pt_slabs/index.blade.php` | PT slab admin UI |
| `database/seeders/ProfessionalTaxSlabSeeder.php` | Seed slabs per company |

---

## 1. PF (Provident Fund)

- **Employee flag:** `employees.pf_enabled` (default `true`) – create/edit employee form.
- **PF wage basis:** `employees.pf_wage_basis` – `statutory_ceiling` (default) or `actual_wages`.
  - **Statutory ceiling:** PF wages capped at ₹15,000 → employee share max ₹1,800/month.
  - **Actual wages:** 12% of full PF-applicable wages (no ₹1,800 cap).
- **LOP/LWP on PF:** `employees.pf_deduct_lop` (default `false`). When enabled: `PF = full-month PF × (paid days ÷ calendar days in month)`.
- **UAN:** Required when PF is enabled (12 digits). Without UAN, PF amount is **0** and a warning is logged.
- **Basic for PF:** Sum of earnings where salary component `is_pf_applicable = 1` (full month unless LOP proration is enabled).
- **Code:** `StatutoryService::calculatePF()`, `StatutoryService::resolvePfWage()`

---

## 2. ESI

- **Flag:** `employees.esi_enabled` (default `true`).
- **LOP/LWP on ESI:** `employees.esi_deduct_lop` (default `false`). When enabled: `ESI = full-month ESI × (paid days ÷ calendar days in month)`.
- **Rate:** 0.75% of ESI gross base when eligible.
- **Eligibility:** Gross ≤ ₹21,000 or ESI contribution-period rules (`StatutoryService::isEligibleForESI()`).
- **ESI gross base:** Components with `is_esic_applicable`, else full gross.

---

## 3. PT (Professional Tax)

- **Employee:** `professional_tax_state` – dropdown of Indian states (`states`, `country_id = 99`).
- **Company slabs:** Table `professional_tax_slabs` (state, salary_from, salary_to, tax_amount).
- **Admin:** `payroll/admin/pt-slabs` → `PTSlabController`.
- **Fallback:** `config/payroll.php` → `default_pt_by_state` if no company slab matches.
- **PT gross base:** Components with `is_pt_applicable`, else full gross.

---

## 4. TDS

- `TaxService::calculateTDS()` using `employees.tax_regime` (`old` / `new`), YTD from locked batches, remaining FY months.

---

## 5. Loan recovery

- `LoanService::processDeduction()` – active `employee_loans`, EMI capped by remaining balance.

---

## 6. Late penalty

- Counts attendance rows in the month with `time_late` not `00:00`.
- Amount per late = salary component code **`LATE_PENALTY`** amount, or `PAYROLL_LATE_PENALTY_AMOUNT` in `.env` / `config/payroll.php`.

---

## 7. Other deductions

Mapped by **salary structure** deduction components with codes:

- `UNIFORM_CHARGES`
- `FOOD_RECOVERY`
- `NOTICE_PERIOD_RECOVERY`

Assign amounts in **Employee → Salary → Payroll setup** (salary structure mapping).

Other deduction-type components (not in the list above) are included separately in structure deductions.

---

## Batch output

Stored on `payroll_batch_items`:

- `statutory_breakdown` – JSON: PF, ESI, PT, TDS, `DEDUCTION_SUMMARY`, employer PF/ESI
- `deductions_breakdown` – loan, late penalty, other lines
- `total_deductions`, `net_salary`, `gross_earnings`

---

## Setup checklist

1. Run migration: `php artisan migrate`
2. Seed states (if empty): `php artisan db:seed --class=StateSeeder`
3. Seed PT for company: `ProfessionalTaxSlabSeeder::seedForCompany($companyId)` in tinker
4. Set employee: PF enabled, UAN, PT state, ESIC if applicable
5. Map salary components (BASIC, other deductions, optional `LATE_PENALTY`)
6. Process payroll batch via `PayrollService` / admin batch job
