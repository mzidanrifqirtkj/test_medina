<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\QueueLog;
use App\Models\Counter;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $query = Queue::with([ 'serviceCategory', 'counter' ])
            ->when($request->filled('date'), fn($q) => $q->whereDate('created_at', $request->date), fn($q) => $q->today())
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('service_category_id'), fn($q) => $q->where('service_category_id', $request->service_category_id))
            ->orderByPriority();

        $queues = $query->paginate(20);
        $categories = ServiceCategory::active()->get();
        $counters = Counter::active()->get();

        $currentServing = Queue::today()
            ->whereIn('status', [ 'called', 'serving' ])
            ->with([ 'serviceCategory', 'counter' ])
            ->orderByDesc('called_at')
            ->first();

        $skippedQueues = Queue::today()
            ->whereIn('status', [ 'no_show', 'cancelled' ])
            ->orderBy('queue_number')
            ->get();

        return view('admin.queues.index', compact('queues', 'categories', 'counters', 'currentServing', 'skippedQueues'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'priority' => 'nullable|boolean',
        ]);

        DB::beginTransaction();
        try {
            $queue = Queue::create([
                'queue_number' => Queue::generateQueueNumber($validated[ 'service_category_id' ]),
                'service_category_id' => $validated[ 'service_category_id' ],
                'customer_name' => $validated[ 'customer_name' ] ?? null,
                'customer_phone' => $validated[ 'customer_phone' ] ?? null,
                'priority' => $validated[ 'priority' ] ?? 0,
                'status' => Queue::STATUS_WAITING,
            ]);

            $this->logAction($queue, QueueLog::ACTION_CREATED, null, Queue::STATUS_WAITING);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian berhasil dibuat',
                'data' => $queue->load('serviceCategory'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal membuat antrian: ' . $e->getMessage()], 500);
        }
    }

    public function callNext(Request $request)
    {
        $validated = $request->validate([
            'counter_id' => 'required|exists:counters,id',
            'service_category_id' => 'nullable|exists:service_categories,id',
        ]);

        DB::beginTransaction();
        try {
            $queue = Queue::today()
                ->waiting()
                ->when($request->filled('service_category_id'), fn($q) => $q->where('service_category_id', $request->service_category_id))
                ->orderByPriority()
                ->first();

            if (!$queue) {
                return response()->json([ 'success' => false, 'message' => 'Tidak ada antrian yang menunggu' ], 404);
            }

            $oldStatus = $queue->status;
            $queue->update([
                'status' => Queue::STATUS_CALLED,
                'counter_id' => $validated[ 'counter_id' ],
                'called_at' => now(),
            ]);

            $this->logAction($queue, QueueLog::ACTION_CALLED, $oldStatus, Queue::STATUS_CALLED);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian berhasil dipanggil',
                'data' => $queue->load([ 'serviceCategory', 'counter' ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal memanggil antrian: ' . $e->getMessage()], 500);
        }
    }

    public function call(Queue $queue, Request $request)
    {
        if ($queue->status !== Queue::STATUS_WAITING) {
            return response()->json([ 'success' => false, 'message' => 'Hanya antrian yang menunggu yang bisa dipanggil' ], 400);
        }

        $validated = $request->validate([ 'counter_id' => 'required|exists:counters,id' ]);

        DB::beginTransaction();
        try {
            $oldStatus = $queue->status;
            $queue->update([
                'status' => Queue::STATUS_CALLED,
                'counter_id' => $validated[ 'counter_id' ],
                'called_at' => now(),
            ]);

            $this->logAction($queue, QueueLog::ACTION_CALLED, $oldStatus, Queue::STATUS_CALLED);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian berhasil dipanggil',
                'data' => $queue->load([ 'serviceCategory', 'counter' ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal memanggil antrian: ' . $e->getMessage()], 500);
        }
    }

    public function recall(Queue $queue)
    {
        if ($queue->status !== Queue::STATUS_CALLED) {
            return response()->json([ 'success' => false, 'message' => 'Hanya antrian yang sudah dipanggil yang bisa dipanggil ulang' ], 400);
        }

        $queue->update([ 'called_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Antrian dipanggil ulang',
            'data' => $queue->load([ 'serviceCategory', 'counter' ]),
        ]);
    }

    public function serve(Queue $queue)
    {
        if ($queue->status !== Queue::STATUS_CALLED) {
            return response()->json([ 'success' => false, 'message' => 'Antrian harus dalam status dipanggil untuk mulai dilayani' ], 400);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $queue->status;
            $queue->update([ 'status' => Queue::STATUS_SERVING, 'served_at' => now()]);

            $this->logAction($queue, QueueLog::ACTION_SERVED, $oldStatus, Queue::STATUS_SERVING);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pelayanan dimulai',
                'data' => $queue->load([ 'serviceCategory', 'counter' ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal memulai pelayanan: ' . $e->getMessage()], 500);
        }
    }

    public function complete(Queue $queue)
    {
        if (!in_array($queue->status, [ Queue::STATUS_CALLED, Queue::STATUS_SERVING ])) {
            return response()->json([ 'success' => false, 'message' => 'Antrian harus dalam status dipanggil atau dilayani untuk diselesaikan' ], 400);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $queue->status;
            $queue->update([ 'status' => Queue::STATUS_COMPLETED, 'completed_at' => now()]);

            $this->logAction($queue, QueueLog::ACTION_COMPLETED, $oldStatus, Queue::STATUS_COMPLETED);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian selesai',
                'data' => $queue->load([ 'serviceCategory', 'counter' ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal menyelesaikan antrian: ' . $e->getMessage()], 500);
        }
    }

    public function cancel(Queue $queue, Request $request)
    {
        if (in_array($queue->status, [ Queue::STATUS_COMPLETED, Queue::STATUS_CANCELLED ])) {
            return response()->json([ 'success' => false, 'message' => 'Antrian tidak dapat dibatalkan' ], 400);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $queue->status;
            $queue->update([
                'status' => Queue::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'notes' => $request->notes,
            ]);

            $this->logAction($queue, QueueLog::ACTION_CANCELLED, $oldStatus, Queue::STATUS_CANCELLED, $request->notes);
            DB::commit();

            return response()->json([ 'success' => true, 'message' => 'Antrian dibatalkan', 'data' => $queue ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal membatalkan antrian: ' . $e->getMessage()], 500);
        }
    }

    public function noShow(Queue $queue)
    {
        if ($queue->status !== Queue::STATUS_CALLED) {
            return response()->json([ 'success' => false, 'message' => 'Hanya antrian yang dipanggil yang bisa ditandai tidak hadir' ], 400);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $queue->status;
            $queue->update([ 'status' => Queue::STATUS_NO_SHOW, 'cancelled_at' => now()]);

            $this->logAction($queue, QueueLog::ACTION_NO_SHOW, $oldStatus, Queue::STATUS_NO_SHOW);
            DB::commit();

            return response()->json([ 'success' => true, 'message' => 'Antrian ditandai tidak hadir', 'data' => $queue ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal menandai antrian: ' . $e->getMessage()], 500);
        }
    }

    public function skipToPrevious(Request $request)
    {
        $validated = $request->validate([
            'counter_id' => 'required|exists:counters,id',
            'current_queue_id' => 'required|exists:queues,id',
        ]);

        $currentQueue = Queue::find($validated[ 'current_queue_id' ]);
        $prevQueue = Queue::today()
            ->waiting()
            ->where('created_at', '<', $currentQueue->created_at)
            ->orderByPriority()
            ->orderByDesc('created_at')
            ->first();

        if (!$prevQueue) {
            return response()->json([ 'success' => false, 'message' => 'Tidak ada antrian sebelumnya' ], 404);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $prevQueue->status;
            $prevQueue->update([
                'status' => Queue::STATUS_CALLED,
                'counter_id' => $validated[ 'counter_id' ],
                'called_at' => now(),
            ]);

            $this->logAction($prevQueue, QueueLog::ACTION_CALLED, $oldStatus, Queue::STATUS_CALLED);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian sebelumnya dipanggil',
                'data' => $prevQueue->load([ 'serviceCategory', 'counter' ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([ 'success' => false, 'message' => 'Gagal memanggil antrian: ' . $e->getMessage()], 500);
        }
    }

    private function logAction(Queue $queue, string $action, ?string $oldStatus, string $newStatus, ?string $notes = null): void
    {
        QueueLog::create([
            'queue_id' => $queue->id,
            'admin_id' => Auth::guard('admin')->id(),
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
