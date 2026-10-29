# Mobile attendance and task APIs

All endpoints require the employee's Sanctum bearer token, except login. The versioned base path is `/api/v1/employee` (the existing legacy `/api/employee` routes remain available).

## Punch in and punch out

Send `multipart/form-data` to `POST /attendance/punch-in` or `POST /attendance/punch-out` with:

| Field | Required | Format |
| --- | --- | --- |
| `latitude` | Yes | Number from -90 to 90 |
| `longitude` | Yes | Number from -180 to 180 |
| `image` | No | JPEG, PNG, or WebP image, maximum 5 MB. Send it to save the punch photo; older clients may omit it. |
| `timestamp` | No | ISO 8601 date/time; defaults to server time |
| `device_id` | Punch in only | Optional device identifier, maximum 255 characters |

The existing response envelope and fields are unchanged. A saved punch photo can be retrieved from `GET /attendance/{attendance_id}/photo/in` or `GET /attendance/{attendance_id}/photo/out`; both URLs require authentication and are scoped to the signed-in employee.

## Live location updates

While punched in, periodically send JSON to `POST /attendance/location`:

```json
{
  "latitude": 19.076,
  "longitude": 72.8777,
  "accuracy": 12.5,
  "recorded_at": "2026-10-23T10:30:00+05:30"
}
```

`latitude` and `longitude` are required. `accuracy` is optional in meters, and `recorded_at` is optional ISO 8601 time (defaults to server time). Points are stored against the employee's active attendance. Requests without an active punch-in return HTTP 409. This endpoint allows up to 60 requests per minute; mobile clients should send location only at the interval required by the product, rather than on every GPS callback.

## Assigned tasks

- `GET /tasks?per_page=25` lists only tasks assigned to the signed-in employee. `per_page` is clamped to 1–100. The response includes `data` and pagination `meta`; each task includes `is_primary` to identify its primary assignee.
- `PATCH /tasks/{task_id}/status` updates an assigned task:

```json
{
  "task_status": "ongoing",
  "task_progress": 40
}
```

Allowed `task_status` values are `not started`, `ongoing`, and `completed`. `task_progress` is optional and must be an integer from 0 to 100. Setting status to `completed` sets progress to 100. An employee cannot read or update a task that is not assigned to them.

## Database deployment

Run `php artisan migrate` to add private punch photo paths and the `attendance_location_updates` table before deploying the updated mobile client.
