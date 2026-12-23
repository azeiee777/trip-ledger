{{-- x-data for the expense form. Expects $expense (or null), $members and $carGroups. --}}
@php
$failed = old('_form') === 'expense';
$type = $failed ? old('split_type', 'equal') : ($expense?->split_type ?? 'equal');
$existing = $expense?->splits->keyBy('trip_member_id') ?? collect();
$old = $failed ? (array) old('splits', []) : [];

$people = $members->map(function ($member) use ($failed, $type, $old, $existing, $expense) {
    $split = $existing->get($member->id);

    return [
        'id' => $member->id,
        'name' => $member->display_name,
        // Editing must show exactly who shares the expense today. Anyone left out
        // stays unticked, otherwise saving would quietly add them back in.
        'included' => match (true) {
            $failed && $type === 'equal' => array_key_exists($member->id, $old),
            $expense?->split_type === 'equal' => $split !== null && ! $split->is_excluded,
            default => (bool) $member->is_active,
        },
        'custom' => $failed && $type === 'custom' ? ($old[$member->id] ?? '') : ($expense?->split_type === 'custom' && $split ? $split->share_amount : ''),
        'percent' => $failed && $type === 'percentage' ? ($old[$member->id] ?? '') : ($expense?->split_type === 'percentage' && $split ? $split->share_percentage : ''),
    ];
})->values();

// A new expense starts in the currency of the one before it, so a trip abroad
// stays in its currency and goes back to rupees once somebody pays in rupees
$last = $expense || $failed ? null : $trip->expenses()->latest('id')->first(['id', 'currency', 'exchange_rate']);

$state = [
    'amount' => $failed ? old('amount') : $expense?->amount,
    'currency' => $failed ? (old('currency') ?: 'INR') : ($expense?->currency ?? $last?->currency ?? 'INR'),
    'original' => $failed ? old('original_amount') : $expense?->original_amount,
    'rate' => $failed ? old('exchange_rate') : ($expense?->exchange_rate ?? $last?->exchange_rate),
    'type' => $type,
    'carGroup' => (string) ($failed ? old('car_group_id') : $expense?->car_group_id),
    'people' => $people,
    'cars' => $carGroups->map(fn ($car) => ['id' => $car->id, 'name' => $car->name, 'members' => array_map('intval', $car->member_ids ?? [])])->values(),
];
@endphp
x-data="expenseForm({{ Js::from($state) }})"
