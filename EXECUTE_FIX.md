# HRMS Role Permission Fix - Quick Start Guide

## Execute These Commands

### **Step 1: Verify Permissions Exist in Database**
```bash
php artisan db:seed --class=PermissionsSeeder
```

### **Step 2: Seed Admin and Employee Default Permissions**
```bash
# Option A: Seed both at once
php artisan db:seed --class=AdminRolePermissionsSeeder --class=EmployeeRolePermissionsSeeder

# Option B: Seed separately
php artisan db:seed --class=AdminRolePermissionsSeeder
php artisan db:seed --class=EmployeeRolePermissionsSeeder
```

### **Step 3: Clear Cache**
```bash
php artisan optimize:clear
```

### **Step 4: Verify in Database** (Optional)
```bash
# Check admin role - should have many permissions
SELECT COUNT(*) as permission_count 
FROM role_has_permissions 
WHERE role_id = 1;

# Check employee role - should have ~14 permissions
SELECT COUNT(*) as permission_count 
FROM role_has_permissions 
WHERE role_id = 2;

# View specific permissions assigned to employee
SELECT p.name 
FROM role_has_permissions rp
JOIN permissions p ON rp.permission_id = p.id
WHERE rp.role_id = 2
ORDER BY p.name;
```

## Test the Fix

### **Via Admin Panel:**
1. Log in as admin
2. Go to **Settings > Roles and Access**
3. You should now see a blue **"Permission"** button for the Employee role
4. Click it to manage Employee permissions

### **Via Employee Login:**
1. Create/note an employee user account
2. Log in with employee credentials
3. Dashboard should appear
4. Sidebar should show modules based on permissions:
   - Employees
   - Timesheets (Attendance, Holidays, Leaves)
   - Organization (Company, Department, Location)
   - Announcements & Policy
   - Calendar

## What Was Fixed

| Problem | Before | After |
|---------|--------|-------|
| Permission button for Employee | ❌ Hidden | ✅ Visible |
| Employee role permissions | ❌ None (0) | ✅ 14+ permissions |
| Sidebar menus for employees | ❌ Empty | ✅ Showing allowed modules |
| Admin can manage employee perms | ❌ No way to do it | ✅ Via Permission button |

## Important Files

- **Modified:** `app/Http/Controllers/RoleController.php` 
- **Created:** `database/seeders/AdminRolePermissionsSeeder.php`
- **Created:** `database/seeders/EmployeeRolePermissionsSeeder.php`
- **Documentation:** `ROLE_PERMISSION_FIX.md` (detailed guide)

## Customizing Employee Permissions

After initial setup, you can modify them:

**Via UI:**
- Settings > Roles and Access > Employee > Permission > Check/Uncheck items > Submit

**Via Code (for deployment):**
- Edit `EmployeeRolePermissionsSeeder.php` 
- Modify the `$employeePermissions` array
- Re-run seeder

## Command Reference - All in One

```bash
# Complete setup in one command
php artisan db:seed --class=PermissionsSeeder && \
php artisan db:seed --class=AdminRolePermissionsSeeder && \
php artisan db:seed --class=EmployeeRolePermissionsSeeder && \
php artisan optimize:clear && \
php artisan config:clear
```

## Troubleshooting

**Permissions still not showing?**
```bash
# Hard reset the permission cache
php artisan cache:forget spatie.permission.cache
php artisan optimize:clear
```

**Can't access permission page?**
- Verify you're logged in as admin (role_id = 1)
- Check `RoleController.php` was properly modified

**Employees still see empty sidebar?**
- Verify seeders ran successfully
- Check `role_has_permissions` table has entries for role_id = 2
- Clear browser cache (Ctrl+Shift+Delete)

## Support

For detailed information, see: `ROLE_PERMISSION_FIX.md`
