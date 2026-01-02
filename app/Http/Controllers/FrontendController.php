<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use App\Models\Counter;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    public function index()
    {
        return view('frontend.index');
    }

    public function getQueueStatus()
    {
        $currentQueue = Queue::today()
            ->whereIn('status', [ 'called', 'serving' ])
            ->with([ 'serviceCategory', 'counter' ])
            ->orderByDesc('called_at')
            ->first();

        $counters = Counter::active()
            ->with([ 'queues' => fn($q) => $q->today()->whereIn('status', [ 'called', 'serving' ])->orderByDesc('called_at')->limit(1) ])
            ->get()
            ->map(fn($counter) => [
                'id' => $counter->id,
                'name' => $counter->name,
                'code' => $counter->code,
                'current_queue' => $counter->queues->first() ? [
                    'id' => $counter->queues->first()->id,
                    'queue_number' => $counter->queues->first()->queue_number,
                    'status' => $counter->queues->first()->status,
                    'status_label' => $counter->queues->first()->status_label,
                    'called_at' => $counter->queues->first()->called_at?->format('H:i:s'),
                ] : null,
            ]);

        $waitingQueues = Queue::today()
            ->waiting()
            ->with('serviceCategory')
            ->orderByPriority()
            ->limit(20)
            ->get()
            ->map(fn($queue) => [
                'id' => $queue->id,
                'queue_number' => $queue->queue_number,
                'service_category' => $queue->serviceCategory?->name,
                'priority' => $queue->priority,
                'created_at' => $queue->created_at->format('H:i:s'),
            ]);

        $stats = [
            'total_today' => Queue::today()->count(),
            'waiting' => Queue::today()->waiting()->count(),
            'completed' => Queue::today()->completed()->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'current_queue' => $currentQueue ? [
                    'id' => $currentQueue->id,
                    'queue_number' => $currentQueue->queue_number,
                    'status' => $currentQueue->status,
                    'status_label' => $currentQueue->status_label,
                    'counter' => $currentQueue->counter?->name,
                    'service_category' => $currentQueue->serviceCategory?->name,
                    'called_at' => $currentQueue->called_at?->format('H:i:s'),
                ] : null,
                'counters' => $counters,
                'waiting_queues' => $waitingQueues,
                'stats' => $stats,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    public function createQueue(Request $request)
    {
        $validated = $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'priority' => 'nullable|boolean',
        ]);

        try {
            $queue = Queue::create([
                'queue_number' => Queue::generateQueueNumber($validated[ 'service_category_id' ]),
                'service_category_id' => $validated[ 'service_category_id' ],
                'customer_name' => $validated[ 'customer_name' ] ?? null,
                'customer_phone' => $validated[ 'customer_phone' ] ?? null,
                'priority' => $validated[ 'priority' ] ?? 0,
                'status' => Queue::STATUS_WAITING,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Antrian berhasil dibuat',
                'data' => [
                    'queue_number' => $queue->queue_number,
                    'service_category' => $queue->serviceCategory?->name,
                    'waiting_count' => Queue::today()->waiting()->count(),
                    'created_at' => $queue->created_at->format('d M Y H:i:s'),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([ 'success' => false, 'message' => 'Gagal membuat antrian' ], 500);
        }
    }

    public function getServiceCategories()
    {
        return response()->json([
            'success' => true,
            'data' => ServiceCategory::active()->select('id', 'name', 'code', 'description')->get(),
        ]);
    }
}
