<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Modules\Core\Support\LocalTime;
use Modules\Expense\Models\Expense;
use Modules\Member\Models\Person;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;

/**
 * The owner's view of the whole service: growth, use and whether the server is
 * healthy. Counts and totals only; nobody's trips or contact details.
 */
class AdminController extends Controller
{
    public function __invoke(Request $request): View
    {
        $now = now();
        $week = $now->copy()->subDays(7);
        $month = $now->copy()->subDays(30);

        $users = [
            'total' => User::count(),
            'verified' => User::whereNotNull('email_verified_at')->count(),
            'new_week' => User::where('created_at', '>=', $week)->count(),
            'new_month' => User::where('created_at', '>=', $month)->count(),
            'two_factor' => User::whereNotNull('two_factor_confirmed_at')->count(),
            'active_week' => DB::table('trip_audit_log')->where('created_at', '>=', $week)->whereNotNull('user_id')->distinct()->count('user_id'),
            'active_month' => DB::table('trip_audit_log')->where('created_at', '>=', $month)->whereNotNull('user_id')->distinct()->count('user_id'),
        ];

        // Sample trips are made up, so they are left out of every figure
        $real = fn ($query) => $query->whereHas('trip', fn ($t) => $t->where('is_sample', false));

        $trips = [
            'total' => Trip::where('is_sample', false)->count(),
            'samples' => Trip::where('is_sample', true)->count(),
            'new_month' => Trip::where('is_sample', false)->where('created_at', '>=', $month)->count(),
            'by_status' => Trip::where('is_sample', false)->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
            'people' => Person::count(),
        ];

        $money = [
            'expenses' => Expense::tap($real)->count(),
            'expenses_month' => Expense::tap($real)->where('created_at', '>=', $month)->count(),
            'tracked' => (float) Expense::countable()->tap($real)->sum('amount'),
            'receipts' => Expense::tap($real)->whereNotNull('receipt_image')->count(),
            'payments' => Settlement::tap($real)->where('paid_amount', '>', 0)->count(),
            'settled' => (float) Settlement::tap($real)->sum('paid_amount'),
        ];

        return view('admin', [
            'users' => $users,
            'trips' => $trips,
            'money' => $money,
            'weeks' => $this->signupsByWeek(12),
            'recent' => User::latest('id')->limit(8)->withCount('trips')->get(['id', 'name', 'created_at', 'email_verified_at', 'two_factor_confirmed_at']),
            'health' => $this->health(),
        ]);
    }

    /** Sign-ups per week, oldest first, counted in PHP so it works on any database. */
    private function signupsByWeek(int $weeks): array
    {
        $start = LocalTime::now()->startOfWeek()->subWeeks($weeks - 1);
        $counts = array_fill(0, $weeks, 0);

        foreach (User::where('created_at', '>=', $start)->pluck('created_at') as $created) {
            $index = (int) floor($start->diffInDays(LocalTime::at($created)) / 7);
            if ($index >= 0 && $index < $weeks) {
                $counts[$index]++;
            }
        }

        return collect($counts)->map(fn ($n, $i) => ['label' => $start->addWeeks($i)->format('j M'), 'value' => $n])->all();
    }

    private function health(): array
    {
        $backups = collect(File::glob(storage_path('app/private/backups/tripledger-*.sql.gz')))->sort()->values();
        $last = $backups->last();
        $free = @disk_free_space(storage_path());
        $lastBackup = $last ? Carbon::createFromTimestamp(filemtime($last)) : null;

        return [
            ['Last backup', $lastBackup ? $lastBackup->diffForHumans() : 'None yet', $lastBackup && $lastBackup->gt(now()->subDays(2))],
            ['Backups kept', $backups->count().' · '.round($backups->sum(fn ($f) => filesize($f)) / 1048576, 1).' MB', $backups->isNotEmpty()],
            ['Email', config('mail.default') === 'log' ? 'Not sending (written to the log)' : 'Sending through '.config('mail.default'), config('mail.default') !== 'log'],
            ['Debug pages', config('app.debug') ? 'On: turn off in production' : 'Off', ! config('app.debug')],
            ['Sessions', config('session.driver').(config('session.secure') ? ', secure cookies' : ''), config('session.driver') === 'database'],
            ['Disk space free', $free === false ? 'Unknown' : round($free / 1073741824, 1).' GB', $free === false || $free > 1073741824],
            ['PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.4.1', '>=')],
            ['Laravel', app()->version(), true],
        ];
    }
}
