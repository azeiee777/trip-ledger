<?php

namespace Modules\Settlement\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class Settlement extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => ['label' => 'Due', 'tone' => 'warning'],
        'partial' => ['label' => 'Part paid', 'tone' => 'info'],
        'paid' => ['label' => 'Settled', 'tone' => 'success'],
    ];

    public const METHODS = ['upi' => 'UPI', 'cash' => 'Cash', 'bank' => 'Bank transfer'];

    protected $fillable = [
        'trip_id', 'payer_member_id', 'receiver_member_id',
        'amount', 'status', 'paid_amount', 'payment_method',
        'payment_note', 'settled_at', 'reminded_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'settled_at' => 'datetime',
        'reminded_at' => 'datetime',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(TripMember::class, 'payer_member_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(TripMember::class, 'receiver_member_id');
    }

    public function getRemainingAmountAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    /** Deep link that opens a UPI app with the payment filled in, or null without a UPI ID. */
    public function getUpiLinkAttribute(): ?string
    {
        $upi = $this->receiver?->payable_upi;

        if (! $upi) {
            return null;
        }

        return 'upi://pay?'.http_build_query([
            'pa' => $upi,
            'pn' => $this->receiver->display_name,
            'am' => number_format($this->remaining_amount, 2, '.', ''),
            'tn' => 'TripLedger settlement',
            'cu' => 'INR',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Where a reminder goes: the account's address, else the one they were invited with. */
    public function payerEmail(): ?string
    {
        $payer = $this->payer;

        return $payer?->user?->email ?: $payer?->invite_email ?: $payer?->person?->email;
    }

    /**
     * The payer's phone number, if this user may see it: the organiser, or whoever
     * added the payer to their people. Anyone else picks the chat in WhatsApp.
     */
    public function payerPhoneFor(User $viewer): ?string
    {
        $payer = $this->payer;

        if (! $this->trip?->isManagedBy($viewer) && $payer?->person?->created_by !== $viewer->id) {
            return null;
        }

        return $payer?->user?->phone ?: $payer?->guest_phone ?: $payer?->person?->phone;
    }

    /** Hours until the payer can be reminded again; one reminder a day at most. */
    public function remindableIn(): int
    {
        return $this->reminded_at && $this->reminded_at->gt(now()->subDay())
            ? (int) ceil(now()->diffInMinutes($this->reminded_at->copy()->addDay()) / 60)
            : 0;
    }
}
