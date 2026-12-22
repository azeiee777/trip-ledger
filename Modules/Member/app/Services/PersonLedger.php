<?php

namespace Modules\Member\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Member\Models\Person;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\TripMember;

/**
 * Amounts per person, added up over the trips the viewer can open. The figures
 * are the trip balances themselves, so a person's page and the trip always agree.
 */
class PersonLedger
{
    public function __construct(private SettlementEngine $engine) {}

    /**
     * @return Collection<int, object{person: Person, trips: int, paid: float, share: float, net: float, between: float}>
     *                                                                                                                    between: positive when they owe the viewer, negative when the viewer owes them
     */
    public function everyone(User $viewer): Collection
    {
        $people = Person::visibleTo($viewer)->others($viewer)->orderBy('name')->get()->keyBy('id');
        $memberships = $this->memberships($viewer)->get(['id', 'trip_id', 'person_id', 'user_id', 'invite_status']);

        $positions = $this->engine->positions($memberships->pluck('id'));
        $personOf = $memberships->pluck('person_id', 'id');
        $between = $this->between($viewer, $memberships)
            ->groupBy(fn (Settlement $s) => $personOf[$s->viewer_pays ? $s->receiver_member_id : $s->payer_member_id] ?? 0)
            ->map(fn ($rows) => $rows->sum(fn ($s) => ($s->viewer_pays ? -1 : 1) * Money::toMinor($s->remaining_amount)));

        $byPerson = $memberships->groupBy('person_id');

        return $people->map(function (Person $person) use ($byPerson, $positions, $between) {
            $rows = ($byPerson[$person->id] ?? collect())->map(fn ($m) => $positions[$m->id]);

            return (object) [
                'person' => $person,
                'trips' => $rows->count(),
                'paid' => Money::fromMinor($rows->sum('paid')),
                'share' => Money::fromMinor($rows->sum('share')),
                'net' => Money::fromMinor($rows->sum('net')),
                'between' => Money::fromMinor((int) ($between[$person->id] ?? 0)),
            ];
        })->values();
    }

    /** One person in detail. */
    public function of(Person $person, User $viewer): object
    {
        $memberships = $this->memberships($viewer)->where('person_id', $person->id)->with('trip')->get();
        $positions = $this->engine->positions($memberships->pluck('id'));

        $trips = $memberships
            ->map(fn (TripMember $m) => (object) ['member' => $m, 'trip' => $m->trip, ...array_map(Money::fromMinor(...), $positions[$m->id])])
            ->sortByDesc(fn ($row) => [$row->trip->start_date?->timestamp ?? 0, $row->trip->id])
            ->values();

        $sum = fn (string $key) => Money::fromMinor($trips->sum(fn ($row) => Money::toMinor($row->$key)));

        $due = $person->user_id === $viewer->id
            ? collect()
            : $this->between($viewer)
                ->filter(fn ($s) => $memberships->contains('id', $s->viewer_pays ? $s->receiver_member_id : $s->payer_member_id))
                ->values();

        return (object) [
            'trips' => $trips,
            'paid' => $sum('paid'),
            'share' => $sum('share'),
            'net' => $sum('net'),
            'due' => $due,
            'between' => Money::fromMinor($due->sum(fn ($s) => ($s->viewer_pays ? -1 : 1) * Money::toMinor($s->remaining_amount))),
        ];
    }

    /** Open payments with the viewer on one side; viewer_pays tells which. */
    public function between(User $viewer, ?Collection $memberships = null): Collection
    {
        $mine = $memberships
            ? $memberships->where('user_id', $viewer->id)->where('invite_status', 'accepted')->pluck('id')
            : $this->memberships($viewer)->where('user_id', $viewer->id)->where('invite_status', 'accepted')->pluck('id');

        return Settlement::where('status', '!=', 'paid')
            ->where(fn ($q) => $q->whereIn('payer_member_id', $mine)->orWhereIn('receiver_member_id', $mine))
            ->with(['trip', 'payer.user', 'payer.person', 'receiver.user'])
            ->orderBy('id')
            ->get()
            ->each(function (Settlement $s) use ($mine) {
                $s->viewer_pays = $mine->contains($s->payer_member_id);
            });
    }

    private function memberships(User $viewer)
    {
        return TripMember::whereNotNull('person_id')->whereHas('trip', fn ($t) => $t->visibleTo($viewer));
    }
}
