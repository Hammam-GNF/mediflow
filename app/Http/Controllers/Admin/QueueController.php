<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Services\Queue\QueueWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class QueueController extends Controller
{
    public function __construct(
        private QueueWorkflowService $queueWorkflowService,
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Queue::class);

        $queueCount = Queue::count();
        $calledCount = Queue::where('status', 'called')->count();
        $waitingCount = Queue::where('status', 'waiting')->count();
        $cancelledCount = Queue::where('status', 'cancelled')->count();

        if ($request->ajax()) {

            return DataTables::of(
                Queue::query()
                    ->latest('queue_date')
                    ->with([
                        'registration.patient',
                        'registration.doctor.user',
                        'registration.polyclinic',
                    ])
            )

                ->addIndexColumn()

                ->addColumn('patient_name', function ($queue) {
                    return $queue->registration?->patient?->name ?? '-';
                })

                ->addColumn('doctor_name', function ($queue) {
                    return $queue->registration?->doctor?->user?->name ?? '-';
                })

                ->addColumn('polyclinic_name', function ($queue) {
                    return $queue->registration?->polyclinic?->name ?? '-';
                })

                ->filterColumn('patient_name', function ($query, $keyword) {
                    $query->whereHas('registration.patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('doctor_name', function ($query, $keyword) {
                    $query->whereHas('registration.doctor.user', function ($doctorQuery) use ($keyword) {
                        $doctorQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('polyclinic_name', function ($query, $keyword) {
                    $query->whereHas('registration.polyclinic', function ($polyclinicQuery) use ($keyword) {
                        $polyclinicQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->editColumn('queue_date', function ($queue) {

                    return $queue->queue_date
                        ? $queue->queue_date->format('d-m-Y H:i')
                        : '-';

                })

                ->editColumn('status', function ($queue) {
                    return view(
                        'admin.queues.partials.status-badge',
                        compact('queue')
                    )->render();
                })

                ->addColumn('action', function ($queue) {
                    return view(
                        'admin.queues.partials.actions',
                        compact('queue')
                    )->render();
                })

                ->rawColumns([
                    'status',
                    'action',
                ])

                ->make(true);

        }

        return view('admin.queues.index', compact(
            'queueCount',
            'calledCount',
            'waitingCount',
            'cancelledCount'
        ));
    }

    public function call(Queue $queue)
    {
        $this->authorize('call', $queue);

        $this->queueWorkflowService->call(
            $queue,
            Auth::user()
        );

        return back()->with(
            'success',
            'Queue called successfully.'
        );
    }

    public function cancel(Queue $queue)
    {
        $this->authorize('cancel', $queue);

        $this->queueWorkflowService->cancel(
            $queue,
            Auth::user()
        );

        return back()->with(
            'success',
            'Queue cancelled successfully.'
        );
    }
}