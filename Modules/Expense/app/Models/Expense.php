<?php

namespace Modules\Expense\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\Category;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    /** Split types in display order: key => [label, hint]. */
    public const SPLIT_TYPES = [
        'equal' => ['label' => 'Equal', 'hint' => 'Same share for everyone you pick'],
        'custom' => ['label' => 'Amounts', 'hint' => 'Enter what each person owes'],
        'percentage' => ['label' => 'Percent', 'hint' => 'Share by percentage'],
        'per_car' => ['label' => 'Car group', 'hint' => 'Only the people in one car'],
        'personal' => ['label' => 'Personal', 'hint' => 'Just for your records, never split'],
    ];

    public const STATUSES = [
        'approved' => ['label' => 'Approved', 'tone' => 'success'],
        'pending_approval' => ['label' => 'Needs approval', 'tone' => 'warning'],
        'rejected' => ['label' => 'Rejected', 'tone' => 'danger'],
    ];

    protected $fillable = [
        'trip_id', 'paid_by_member_id', 'category_id', 'car_group_id',
        'title', 'amount', 'currency', 'original_amount', 'exchange_rate', 'split_type', 'note', 'receipt_image',
        'expense_date', 'created_by',
        'approval_status', 'approved_by', 'approved_at', 'rejection_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'expense_date' => 'date',
        'approved_at' => 'datetime',
    ];

    /** Expenses that count towards totals and balances. */
    public function scopeCountable(Builder $query): void
    {
        $query->where('split_type', '!=', 'personal')->where('approval_status', 'approved');
    }

    /**
     * Everything the user is allowed to see. Personal expenses are private to
     * whoever recorded them and the trip owner.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('trip', fn ($t) => $t->visibleTo($user))
            ->where(fn ($q) => $q
                ->where('split_type', '!=', 'personal')
                ->orWhere('created_by', $user->id)
                ->orWhereHas('trip', fn ($t) => $t->where('user_id', $user->id)));
    }

    public function getSplitLabelAttribute(): string
    {
        return self::SPLIT_TYPES[$this->split_type]['label'] ?? ucfirst($this->split_type);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending_approval';
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function paidByMember(): BelongsTo
    {
        return $this->belongsTo(TripMember::class, 'paid_by_member_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function carGroup(): BelongsTo
    {
        return $this->belongsTo(CarGroup::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class);
    }

    public function isPersonal(): bool
    {
        return $this->split_type === 'personal';
    }

    public function comments()
    {
        return $this->hasMany(ExpenseComment::class)->oldest();
    }
}
