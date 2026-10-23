# Admin employee location and primary task employee

## Employee location

The employee detail page has an **Employee Location** tab. It shows the latest tracking status and plots all GPS points saved for a selected attendance date. The current date refreshes every minute while the tab is open; historical dates can be selected manually.

The web endpoint is `GET /staff/employees/{employee}/location?date=YYYY-MM-DD`. It requires `view-details-employee` permission and limits access to the employee's company, except for the global admin role. Map tiles are configurable with `MAP_TILE_URL` and `MAP_TILE_ATTRIBUTION`; defaults use the standard OpenStreetMap raster tiles and visible attribution. Review the provider's privacy, attribution, caching, and usage terms before production use; OpenStreetMap documents its tile requirements at https://operations.osmfoundation.org/policies/tiles/.

## Primary task employee

Task creation requires choosing one of the assigned employees as the primary employee. The task details assignment form preserves the same rule when assignments change. Admin task lists mark the primary employee, and the mobile task API returns `is_primary` for the signed-in employee.

The `employee_task.is_primary` pivot field has a default of `false` for existing assignments. Existing tasks can receive a primary employee from the task details assignment form.

## Database deployment

Run `php artisan migrate` to add location history (if not already migrated) and the primary-assignee pivot field.
