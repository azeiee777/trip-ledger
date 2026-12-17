@use('Modules\Member\Models\Person')
{{-- Person fields for the add and edit dialogs. Expects $subject (a person or null). --}}
@php
$key = $subject?->id ?? 'new';
// Both dialogs are on the page, so only the one that failed shows messages
$bag = old('_person') === (string) $key ? 'person' : 'none';
@endphp
<div class="space-y-5 px-6 py-5">
    <x-ui.input name="name" id="person-name-{{ $key }}" label="Name" :bag="$bag" :value="$subject?->name" maxlength="100" required data-autofocus />
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.input name="phone" id="person-phone-{{ $key }}" type="tel" label="Phone" :bag="$bag" :value="$subject?->phone" maxlength="20" optional />
        <x-ui.input name="upi_id" id="person-upi-{{ $key }}" label="UPI ID" :bag="$bag" :value="$subject?->upi_id" placeholder="name@bank" maxlength="100" optional />
        <x-ui.input name="email" id="person-email-{{ $key }}" type="email" label="Email" :bag="$bag" :value="$subject?->email" maxlength="255" optional />
        <x-ui.input name="city" id="person-city-{{ $key }}" label="City" :bag="$bag" :value="$subject?->city" maxlength="100" optional />
        <x-ui.select name="food_preference" id="person-food-{{ $key }}" label="Food" :bag="$bag" :value="$subject?->food_preference" placeholder="Not set" :options="Person::FOOD" optional />
        <x-ui.input name="emergency_contact" id="person-emergency-{{ $key }}" label="Emergency contact" :bag="$bag" :value="$subject?->emergency_contact" placeholder="Name and number" maxlength="255" optional />
    </div>
</div>
<div class="flex justify-end gap-2 px-6 pb-6">
    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
    <button type="submit" class="btn btn-primary">{{ $subject ? 'Save changes' : 'Add person' }}</button>
</div>
