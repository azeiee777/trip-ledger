@use('Modules\Core\Support\Money')
@php $otp = session('success_otp'); @endphp

@if($isAdmin && $otp)
    <div class="card mb-5 flex flex-wrap items-center justify-between gap-x-8 gap-y-4 p-5">
        <div class="min-w-0 flex-1 basis-72">
            <p class="flex items-center gap-2 font-semibold text-slate-900"><x-ui.icon :name="$otp['sent'] ? 'circle-check' : 'triangle-alert'" :class="$otp['sent'] ? 'text-success-500' : 'text-warning-500'" />{{ $otp['sent'] ? 'Invite sent to '.$otp['email'] : 'The invite email could not be sent' }}</p>
            <p class="mt-1 text-slate-500">{{ $otp['sent'] ? "{$otp['name']} can join with the link and code in the email, or by signing in with that address." : "Give {$otp['name']} this code and the join code link yourself, or try sending it again later." }}</p>
        </div>
        <div class="flex items-center gap-3 rounded-card bg-slate-50 px-4 py-3">
            <div>
                <p class="text-[13px] text-slate-500">Join code</p>
                <p class="tnum text-2xl font-semibold tracking-[0.12em] text-slate-900">{{ $otp['otp'] }}</p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $otp['otp'] }}"><x-ui.icon name="copy" :size="15" /><span data-copy-label>Copy</span></button>
        </div>
    </div>
@endif

<div @class(['grid grid-cols-1 items-start gap-5', 'lg:grid-cols-[minmax(0,1fr)_320px]' => $isAdmin])>
    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">People</h2>
                <p class="card-note">{{ $members->where('is_active', true)->count() }} sharing expenses</p>
            </div>
            @if($isAdmin)<button type="button" class="btn btn-primary btn-sm" data-dialog-open="add-member"><x-ui.icon name="user-plus" :size="16" />Add people</button>@endif
        </div>
        <ul class="divide-y divide-line-soft">
            @foreach($members as $m)
                @php
                    $net = Money::fromMinor($positions[$m->id]['net']);
                    $details = collect([$m->user?->email ?? $m->invite_email, $m->guest_phone ?: $m->user?->phone, $m->payable_upi])->filter()->unique();
                    $isOrganiser = $m->role === 'admin';
                    $bag = "member{$m->id}";
                    $hasErrors = $errors->getBag($bag)->any();
                    $emailEditable = ! $isOrganiser && ! ($m->invite_status === 'accepted' && $m->user_id);
                @endphp
                <li class="flex items-center gap-3 px-5 py-3.5">
                    <x-ui.avatar :name="$m->display_name" :size="42" :class="$m->is_active ? '' : 'opacity-50'" :style="'view-transition-name:person-'.$m->person_id" />
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <a href="{{ route('people.show', $m->person_id) }}" class="rounded font-medium text-slate-900 [overflow-wrap:anywhere] hover:text-accent-600">{{ $m->display_name }}@if($m->user_id === auth()->id()) <span class="font-normal text-slate-400">(you)</span>@endif</a>
                            @if($isOrganiser)<x-ui.badge tone="info">Organiser</x-ui.badge>@endif
                            @if($m->invite_status === 'pending')
                                <x-ui.badge tone="warning">{{ $m->inviteExpired() ? 'Invite expired' : 'Invited' }}</x-ui.badge>
                            @elseif($m->invite_status === 'declined')
                                <x-ui.badge tone="danger">Declined</x-ui.badge>
                            @elseif(! $m->is_active)
                                <x-ui.badge>Inactive</x-ui.badge>
                            @endif
                        </p>
                        {{-- Contact details are for the organiser; everyone else sees names only --}}
                        @if($isAdmin || $m->user_id === auth()->id())
                            <p class="truncate text-[13px] text-slate-500">{{ $details->isNotEmpty() ? $details->implode(' · ') : 'No contact details' }}</p>
                        @elseif($m->invite_status === 'pending')
                            <p class="text-[13px] text-slate-500">Has not joined yet</p>
                        @endif
                    </div>
                    <div class="hidden text-right sm:block">
                        @if($net != 0)
                            <p class="text-[13px] text-slate-500">{{ $net > 0 ? 'Gets back' : 'Owes' }}</p>
                            <x-ui.money :value="abs($net)" :class="'tnum font-medium '.($net > 0 ? 'text-success-600' : 'text-danger-600')" />
                        @else
                            <p class="text-[13px] text-slate-400">No balance</p>
                        @endif
                    </div>
                    @if($isAdmin)
                        <x-ui.menu width="w-60">
                            <x-slot:trigger><button type="button" class="btn btn-ghost btn-icon btn-sm" aria-haspopup="true" :aria-expanded="open" aria-label="Actions for {{ $m->display_name }}"><x-ui.icon name="ellipsis" :size="17" /></button></x-slot:trigger>
                            <button type="button" class="menu-item" data-dialog-open="member-{{ $m->id }}"><x-ui.icon name="pencil" :size="16" />Edit details</button>
                            @if($emailEditable)
                                <button type="button" class="menu-item" data-dialog-open="invite-{{ $m->id }}"><x-ui.icon name="mail" :size="16" />{{ $m->invite_email ? 'Change email' : 'Invite by email' }}</button>
                                @if($m->invite_email && $m->invite_status !== 'accepted')
                                    <form method="POST" action="{{ route('trips.members.resend-invite', [$trip, $m]) }}">@csrf<button type="submit" class="menu-item"><x-ui.icon name="send" :size="16" />Send invite again</button></form>
                                @endif
                            @endif
                            @unless($isOrganiser)
                                <form method="POST" action="{{ route('trips.members.toggle', [$trip, $m]) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="menu-item"><x-ui.icon :name="$m->is_active ? 'archive' : 'check'" :size="16" />{{ $m->is_active ? 'Leave out of new expenses' : 'Include in new expenses' }}</button>
                                </form>
                                <form method="POST" action="{{ route('trips.members.destroy', [$trip, $m]) }}" data-confirm="Remove {{ $m->display_name }}?" data-confirm-body="They lose access to this trip. People who already share expenses cannot be removed, only left out of new ones." data-confirm-action="Remove">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="menu-item menu-item-danger"><x-ui.icon name="trash-2" :size="16" />Remove from trip</button>
                                </form>
                            @endunless
                        </x-ui.menu>

                        <x-ui.dialog id="member-{{ $m->id }}" title="Edit {{ $m->display_name }}" :open="$hasErrors && ! $errors->getBag($bag)->has('invite_email')">
                            <form method="POST" action="{{ route('trips.members.update', [$trip, $m]) }}">
                                @csrf @method('PUT')
                                <div class="space-y-5 px-6 py-5">
                                    @if($m->user_id)
                                        <p class="text-slate-500">{{ $m->display_name }} has a TripLedger account, so the name comes from their profile.</p>
                                    @else
                                        <x-ui.input name="guest_name" id="name-{{ $m->id }}" label="Name" :bag="$bag" :value="$m->guest_name" maxlength="100" required />
                                    @endif
                                    <x-ui.input name="guest_phone" id="phone-{{ $m->id }}" type="tel" label="Phone" :bag="$bag" :value="$m->guest_phone" maxlength="20" optional />
                                    <x-ui.input name="upi_id" id="upi-{{ $m->id }}" label="UPI ID" :bag="$bag" :value="$m->upi_id" placeholder="name@bank" maxlength="100" hint="Lets people pay them with one tap when settling up." optional />
                                </div>
                                <div class="flex justify-end gap-2 px-6 pb-6">
                                    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </x-ui.dialog>

                        @if($emailEditable)
                            <x-ui.dialog id="invite-{{ $m->id }}" :title="$m->invite_email ? 'Change email' : 'Invite '.$m->display_name" description="They get a link and a code to open this trip." :open="$errors->getBag($bag)->has('invite_email')">
                                <form method="POST" action="{{ route('trips.members.update-email', [$trip, $m]) }}">
                                    @csrf @method('PATCH')
                                    <div class="px-6 py-5"><x-ui.input name="invite_email" id="email-{{ $m->id }}" type="email" label="Email" :bag="$bag" :value="$m->invite_email" maxlength="255" required data-autofocus /></div>
                                    <div class="flex justify-end gap-2 px-6 pb-6">
                                        <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                                        <button type="submit" class="btn btn-primary">Send invite</button>
                                    </div>
                                </form>
                            </x-ui.dialog>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if($isAdmin)
        <aside class="card p-5">
            <h2 class="card-title">Invite link</h2>
            <p class="mt-1 text-slate-500">Anyone with this link can sign in and join the trip. Share it only with your group.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="btn btn-secondary flex-1 basis-28" data-copy="{{ route('trips.join', [$trip, $trip->invite_token]) }}"><x-ui.icon name="link" :size="16" /><span data-copy-label>Copy link</span></button>
                <a href="{{ \App\Support\WhatsApp::link("Join {$trip->name} on TripLedger to see what you owe and add expenses: ".route('trips.join', [$trip, $trip->invite_token])) }}" target="_blank" rel="noopener" class="btn btn-secondary flex-1 basis-28"><x-ui.icon name="send" :size="16" />WhatsApp</a>
                <form method="POST" action="{{ route('trips.invite-link.reset', $trip) }}" data-confirm="Reset the invite link?" data-confirm-body="The current link stops working. People who already joined keep their access." data-confirm-action="Reset link">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-icon" aria-label="Reset invite link" title="Reset link"><x-ui.icon name="rotate-ccw" :size="16" /></button>
                </form>
            </div>
            <p class="mt-4 border-t border-line-soft pt-4 text-slate-500">Passing on a join code yourself? It is entered on <button type="button" class="link" data-copy="{{ URL::signedRoute('trips.otp.show', $trip) }}"><span data-copy-label>this page (copy link)</span></button>.</p>
        </aside>
    @endif
</div>

@if($isAdmin || $groups->isNotEmpty())
    <section class="card mt-5 scroll-mt-20" id="car-groups">
        <div class="card-head">
            <div>
                <h2 class="card-title">Car groups</h2>
                <p class="card-note">Split fuel, tolls and parking between the people in one car.</p>
            </div>
            @if($isAdmin)<button type="button" class="btn btn-secondary btn-sm" data-dialog-open="add-car"><x-ui.icon name="plus" :size="15" />New car group</button>@endif
        </div>
        @if($groups->isEmpty())
            <p class="px-5 py-10 text-center text-slate-500">No car groups. Create one if you travel in more than one vehicle.</p>
        @else
            <ul class="divide-y divide-line-soft">
                @foreach($groups as $group)
                    <li class="flex items-center gap-3 px-5 py-3.5">
                        <span class="tile h-10 w-10"><x-ui.icon name="car" :size="17" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-900">{{ $group->model->name }}</p>
                            <p class="truncate text-[13px] text-slate-500">{{ $group->members->map->display_name->implode(', ') ?: 'Nobody in this group' }}</p>
                        </div>
                        @if($isAdmin)
                            <form method="POST" action="{{ route('trips.cargroups.destroy', [$trip, $group->model]) }}" data-confirm="Remove “{{ $group->model->name }}”?" data-confirm-body="Expenses already split with this group keep their shares." data-confirm-action="Remove group">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-icon btn-sm" aria-label="Remove {{ $group->model->name }}"><x-ui.icon name="trash-2" :size="16" /></button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif

@if($isAdmin)
    <x-ui.dialog id="add-member" title="Add people" width="sm:max-w-lg" :open="$errors->pickPeople->any()">
        <form method="POST" action="{{ route('trips.people.attach', $trip) }}">
            @csrf
            <div class="px-6 py-5">
                <p class="mb-4">Pick people you know or type a new name. They share expenses from now on.</p>
                <x-people.picker :people="$people" bag="pickPeople" id="member-people" />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 px-6 pb-6">
                <button type="button" class="link" data-dialog-close data-dialog-open="new-member">Add one person with details</button>
                <button type="submit" class="btn btn-primary">Add to trip</button>
            </div>
        </form>
    </x-ui.dialog>

    <x-ui.dialog id="new-member" title="Add a new person" description="They can share expenses with or without an account." :open="$errors->addMember->any()">
        <form method="POST" action="{{ route('trips.members.store', $trip) }}">
            @csrf
            <div class="space-y-5 px-6 py-5">
                <x-ui.input name="guest_name" id="new-name" label="Name" bag="addMember" maxlength="100" required data-autofocus />
                <x-ui.input name="invite_email" id="new-email" type="email" label="Email" bag="addMember" maxlength="255" hint="Sends an invite, so they can open the trip themselves." optional />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-ui.input name="guest_phone" id="new-phone" type="tel" label="Phone" bag="addMember" maxlength="20" optional />
                    <x-ui.input name="upi_id" id="new-upi" label="UPI ID" bag="addMember" placeholder="name@bank" maxlength="100" optional />
                </div>
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6">
                <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Add person</button>
            </div>
        </form>
    </x-ui.dialog>

    <x-ui.dialog id="add-car" title="New car group" :open="$errors->carGroup->any()">
        <form method="POST" action="{{ route('trips.cargroups.store', $trip) }}">
            @csrf
            <div class="space-y-5 px-6 py-5">
                <x-ui.input name="name" id="car-name" label="Name" bag="carGroup" maxlength="100" placeholder="White Innova" required data-autofocus />
                @php $chosen = $errors->carGroup->any() ? array_map('intval', (array) old('member_ids', [])) : []; @endphp
                <x-ui.field name="member_ids" label="Who rides in it?" bag="carGroup" required>
                    <div class="max-h-64 divide-y divide-line-soft overflow-y-auto rounded-[16px] border border-line">
                        @foreach($members->where('is_active', true) as $m)
                            <label class="flex cursor-pointer items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                                <input type="checkbox" name="member_ids[]" value="{{ $m->id }}" class="checkbox" @checked(in_array($m->id, $chosen, true))>
                                <span class="text-slate-900">{{ $m->display_name }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.field>
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6">
                <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create group</button>
            </div>
        </form>
    </x-ui.dialog>
@endif
