<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\Counter;
use App\Models\ServiceCategory;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_today' => Queue::today()->count(),
            'waiting' => Queue::today()->waiting()->count(),
            'serving' => Queue::today()->whereIn('status', [ 'called', 'serving' ])->count(),
            'completed' => Queue::today()->completed()->count(),
        ];

        $currentQueue = Queue::today()
            ->whereIn('status', [ 'called', 'serving' ])
            ->with([ 'serviceCategory', 'counter' ])
            ->orderByDesc('called_at')
            ->first();

        $nextQueues = Queue::today()
            ->waiting()
            ->with('serviceCategory')
            ->orderByPriority()
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'currentQueue', 'nextQueues'));
    }
}
