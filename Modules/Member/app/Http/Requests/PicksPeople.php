<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Member\Models\Person;
use Modules\Member\Services\TripInviter;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

/** For forms with the people picker: existing people by ID, new ones by name. */
trait PicksPeople
{
    protected function peopleRules(): array
    {
        return [
            'people' => ['nullable', 'array', 'max:60', function (string $attribute, mixed $value, \Closure $fail) {
                $ids = collect($value)->unique();

                if (Person::visibleTo($this->user())->whereIn('id', $ids)->count() !== $ids->count()) {
                    $fail('Choose people from your own list.');
                }
            }],
            'people.*' => ['integer'],
            'new_people' => ['nullable', 'array', 'max:60'],
            'new_people.*' => ['required', 'string', 'max:100'],
            'invite' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Put everyone who was picked on the trip.
     *
     * @return Collection<int, TripMember> only the ones that were not on it yet
     */
    public function addTo(Trip $trip, TripInviter $inviter): Collection
    {
        $before = $trip->members()->pluck('id');

        $members = Person::visibleTo($this->user())->others($this->user())
            ->whereIn('id', $this->validated('people') ?? [])
            ->orderBy('name')->get()
            ->map(fn (Person $person) => $inviter->add($trip, $person, $this->user()));

        $names = collect($this->validated('new_people') ?? [])->map(fn ($name) => Str::squish($name))->filter()->unique(fn ($name) => Str::lower($name));

        $members = $members->concat($names->map(fn ($name) => $inviter->addByName($trip, $name, $this->user())));

        $trip->refreshTotals();

        return $members->whereNotIn('id', $before)->values();
    }
}
