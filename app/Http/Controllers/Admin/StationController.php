<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StationController extends Controller
{
    /**
     * Display the three service stations and their current workload.
     *
     * Release is handled by Records staff at the Records counter,
     * so its queue is included in the Records station's workload.
     */
    public function index(): View
    {
        $stationStatuses = [
            1 => [
                'waiting' => ['waiting_records_intake', 'waiting_release'],
                'serving' => ['at_records_intake', 'at_release'],
                'held' => ['held_records_intake', 'held_release'],
                'release_waiting' => ['waiting_release'],
                'release_serving' => ['at_release'],
                'release_held' => ['held_release'],
            ],
            2 => [
                'waiting' => ['waiting_accounting'],
                'serving' => ['at_accounting'],
                'held' => ['held_accounting'],
            ],
            3 => [
                'waiting' => ['waiting_cashier'],
                'serving' => ['at_cashier'],
                'held' => ['held_cashier'],
            ],
        ];

        $stations = Station::query()
            ->with(['users' => function ($query) {
                $query->where('is_active', true)
                    ->orderBy('name');
            }])
            ->orderBy('id')
            ->get();

        // Count every relevant ticket status in one grouped query. The old
        // implementation issued up to six count queries for each station.
        $allStatuses = collect($stationStatuses)
            ->flatMap(fn (array $statuses) => collect($statuses)->flatten())
            ->unique()
            ->values()
            ->all();

        $ticketCounts = Ticket::query()
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->whereIn('status', $allStatuses)
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $countStatuses = static fn (array $statuses): int => (int) collect($statuses)
            ->sum(fn (string $status) => (int) $ticketCounts->get($status, 0));

        foreach ($stations as $station) {
            $statuses = $stationStatuses[$station->id] ?? null;

            $station->setAttribute('waiting_count', $statuses
                ? $countStatuses($statuses['waiting'])
                : 0);

            $station->setAttribute('serving_count', $statuses
                ? $countStatuses($statuses['serving'])
                : 0);

            $station->setAttribute('held_count', $statuses
                ? $countStatuses($statuses['held'])
                : 0);

            $station->setAttribute('release_waiting_count', $statuses
                ? $countStatuses($statuses['release_waiting'] ?? [])
                : 0);

            $station->setAttribute('release_serving_count', $statuses
                ? $countStatuses($statuses['release_serving'] ?? [])
                : 0);

            $station->setAttribute('release_held_count', $statuses
                ? $countStatuses($statuses['release_held'] ?? [])
                : 0);
        }

        return view('admin.stations', compact('stations'));
    }

    public function toggle(Station $station): RedirectResponse
    {
        $station->update([
            'is_active' => ! $station->is_active,
        ]);

        return back()->with(
            'success',
            $station->is_active
                ? 'Station activated successfully.'
                : 'Station deactivated successfully.'
        );
    }
}