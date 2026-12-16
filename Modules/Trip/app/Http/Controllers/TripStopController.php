<?php

namespace Modules\Trip\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Services\AuditLogService;
use Modules\Trip\Http\Requests\TripStopRequest;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripStop;

class TripStopController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function store(TripStopRequest $request, Trip $trip)
    {
        $validated = $request->validated();

        // New stops go to the end of their day
        $validated['sort_order'] ??= 1 + (int) $trip->stops()->reorder()
            ->when($validated['visit_date'] ?? null, fn ($q, $date) => $q->whereDate('visit_date', $date))
            ->max('sort_order');

        $stop = $trip->stops()->create($validated);
        $this->auditLog->log($trip->id, $request->user()->id, 'stop_added', null, ['name' => $stop->name]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'stop' => $stop]);
        }

        return $this->toItinerary($trip)->with('success', "“{$stop->name}” added to the itinerary.");
    }

    public function update(TripStopRequest $request, Trip $trip, TripStop $stop)
    {
        abort_unless($stop->trip_id === $trip->id, 404);

        $stop->update($request->safe()->except('sort_order'));
        $this->auditLog->log($trip->id, $request->user()->id, 'stop_updated', null, ['name' => $stop->name]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'stop' => $stop->fresh()]);
        }

        return $this->toItinerary($trip)->with('success', "“{$stop->name}” updated.");
    }

    public function destroy(Request $request, Trip $trip, TripStop $stop)
    {
        $this->authorize('update', $trip);
        abort_unless($stop->trip_id === $trip->id, 404);

        $stop->delete();
        $this->auditLog->log($trip->id, $request->user()->id, 'stop_removed', ['name' => $stop->name], null);

        return $this->toItinerary($trip)->with('success', "“{$stop->name}” removed from the itinerary.");
    }

    private function toItinerary(Trip $trip)
    {
        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'itinerary']);
    }
}
