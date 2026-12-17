<?php

namespace Modules\Member\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Services\AuditLogService;
use Modules\Trip\Models\TripMember;

/**
 * Lets signed-in people answer invites sent to their account. These routes
 * require a verified email address, which already proves what the emailed code
 * would: that the invite reached its owner.
 */
class InvitationController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function accept(Request $request, TripMember $member)
    {
        $this->ensureInvited($request, $member);

        $member->update([
            'user_id' => $request->user()->id,
            'invite_status' => 'accepted',
            'invite_accepted_at' => now(),
            'invite_otp' => null,
            'is_active' => true,
            'joined_at' => $member->joined_at ?? now(),
        ]);

        $member->trip->refreshTotals();
        $this->auditLog->log($member->trip_id, $request->user()->id, 'member_joined');

        return redirect()->route('trips.show', $member->trip)->with('success', "You joined {$member->trip->name}.");
    }

    public function decline(Request $request, TripMember $member)
    {
        $this->ensureInvited($request, $member);

        // Not travelling after all, so leave them out of new expenses
        $member->update(['invite_status' => 'declined', 'invite_otp' => null, 'is_active' => false]);
        $member->trip->refreshTotals();
        $this->auditLog->log($member->trip_id, $request->user()->id, 'member_declined');

        return redirect()->route('dashboard')->with('success', 'Invite declined.');
    }

    private function ensureInvited(Request $request, TripMember $member): void
    {
        $invited = TripMember::awaitingReplyFrom($request->user())->whereKey($member->id)->exists();

        abort_unless($invited, 404);
    }
}
