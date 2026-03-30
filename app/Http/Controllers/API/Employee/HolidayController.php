<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * HolidayController (Mobile API)
 *
 * GET /api/employee/holidays
 *
 * Returns published holidays for the authenticated employee's company,
 * grouped into past and upcoming based on today's date.
 */
class HolidayController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user     = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $today = Carbon::today()->format('Y-m-d');

        // Base query: published holidays for the employee's company
        $base = Holiday::where('company_id', $employee->company_id)
            ->where('is_publish', 1);

        // ── Past holidays: end_date < today ───────────────────────────────────
        $past = (clone $base)
            ->whereDate('end_date', '<', $today)
            ->orderByDesc('end_date')
            ->get(['event_name', 'description', 'start_date', 'end_date'])
            ->map(fn ($h) => $this->format($h, 'past'));

        // ── Upcoming holidays: start_date >= today ────────────────────────────
        $upcoming = (clone $base)
            ->whereDate('start_date', '>=', $today)
            ->orderBy('start_date')
            ->get(['event_name', 'description', 'start_date', 'end_date'])
            ->map(fn ($h) => $this->format($h, 'upcoming'));

        return response()->json([
            'status'  => true,
            'message' => 'Holidays retrieved successfully.',
            'data'    => [
                'past'     => $past,
                'upcoming' => $upcoming,
            ],
        ]);
    }

    // -------------------------------------------------------------------------

    /**
     * Format a holiday row for the API response.
     * NOTE: start_date / end_date are returned by the model accessor already
     * formatted per env('Date_Format'). We re-parse and output as Y-m-d so
     * the mobile client always gets a consistent ISO format regardless of the
     * admin panel's display format setting.
     */
    private function format(Holiday $holiday, string $type): array
    {
        return [
            'holiday_name' => $holiday->event_name,
            'start_date'   => Carbon::parse($holiday->getRawOriginal('start_date'))->format('Y-m-d'),
            'end_date'     => Carbon::parse($holiday->getRawOriginal('end_date'))->format('Y-m-d'),
            'description'  => $holiday->description ?: null,
            'type'         => $type,
        ];
    }
}
