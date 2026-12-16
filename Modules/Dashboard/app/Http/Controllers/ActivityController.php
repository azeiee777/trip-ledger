<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Models\TripAuditLog;

class ActivityController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('dashboard::activity', [
            'logs' => TripAuditLog::visibleTo($request->user())
                ->with(['user', 'trip'])
                ->latest('created_at')->latest('id')
                ->paginate(30),
        ]);
    }
}
