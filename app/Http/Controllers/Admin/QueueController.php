<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WorkQueueService;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function index(WorkQueueService $queue): View
    {
        $entries = $queue->entries();

        return view('admin.queue.index', [
            'entries' => $entries,
            'overdueCount' => $entries->where('is_overdue', true)->count(),
            'today' => now(WorkQueueService::TIMEZONE)->startOfDay(),
        ]);
    }
}
