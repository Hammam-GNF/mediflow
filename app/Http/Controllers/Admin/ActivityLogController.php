<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Medication;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogController extends Controller
{
    private const MODULES = [
        'patient' => [
            'label' => 'Patients',
            'subjects' => ['App\\Models\\Patient'],
        ],
        'user' => [
            'label' => 'Users',
            'subjects' => ['App\\Models\\User'],
        ],
        'registration' => [
            'label' => 'Registrations',
            'subjects' => ['App\\Models\\Registration'],
        ],
        'polyclinic' => [
            'label' => 'Polyclinics',
            'subjects' => ['App\\Models\\Polyclinic'],
        ],
        'queue' => [
            'label' => 'Queues',
            'subjects' => ['App\\Models\\Queue'],
        ],
        'doctor' => [
            'label' => 'Doctors',
            'subjects' => ['App\\Models\\Doctor'],
        ],
        'medical_record' => [
            'label' => 'Medical Records',
            'subjects' => ['App\\Models\\MedicalRecord'],
        ],
        'billing' => [
            'label' => 'Billing',
            'subjects' => [
                'App\\Models\\Invoice',
                'App\\Models\\Payment',
                'App\\Models\\InvoiceItem',
                'App\\Models\\Receipt',
            ],
        ],
        'pharmacy' => [
            'label' => 'Pharmacy',
            'subjects' => ['App\\Models\\Medication'],
        ],
        'cashier_shift' => [
            'label' => 'Cashier Shifts',
            'subjects' => ['App\\Models\\CashierShift'],
        ],
        'settings' => [
            'label' => 'Settings',
            'subjects' => ['App\\Models\\Setting'],
        ],
    ];

    private const EVENT_LABELS = [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
        'force_deleted' => 'Force Deleted',
        'force deleted' => 'Force Deleted',
        'called' => 'Queue Called',
        'cancelled' => 'Cancelled',
        'started' => 'Examination Started',
        'examined' => 'Medical Record Created',
        'medication_created' => 'Medication Created',
        'medication_updated' => 'Medication Updated',
        'medication_stock_adjusted' => 'Medication Stock Adjusted',
        'medication_status_changed' => 'Medication Status Changed',
        'cashier_shift_opened' => 'Cashier Shift Opened',
        'cashier_shift_closed' => 'Cashier Shift Closed',
        'payment_created' => 'Payment Created',
        'payment_approved' => 'Payment Approved',
        'payment_rejected' => 'Payment Rejected',
        'payment_refunded' => 'Payment Refunded',
        'item_added' => 'Invoice Item Added',
        'item_deleted' => 'Invoice Item Deleted',
        'discount_updated' => 'Discount Updated',
        'tax_updated' => 'Tax Updated',
        'satusehat_retry' => 'SATUSEHAT Retry Requested',
        'satusehat_retry_succeeded' => 'SATUSEHAT Retry Succeeded',
        'satusehat_retry_already_synced' => 'SATUSEHAT Already Synced',
        'satusehat_retry_in_progress' => 'SATUSEHAT Retry In Progress',
        'satusehat_retry_failed' => 'SATUSEHAT Retry Failed',
        'satusehat_sync_failed' => 'SATUSEHAT Sync Failed',
        'validated' => 'Settings Validated',
        'password_updated' => 'Password Updated',
        'settings_updated' => 'Settings Updated',
    ];

    private const EVENT_FILTERS = [
        'created' => ['created'],
        'updated' => ['updated'],
        'deleted' => ['deleted'],
        'restored' => ['restored'],
        'force_deleted' => ['force_deleted', 'force deleted'],
        'called' => ['called'],
        'cancelled' => ['cancelled'],
        'started' => ['started'],
        'examined' => ['examined'],
        'medication_created' => ['medication_created'],
        'medication_updated' => ['medication_updated'],
        'medication_stock_adjusted' => ['medication_stock_adjusted'],
        'medication_status_changed' => ['medication_status_changed'],
        'cashier_shift_opened' => ['cashier_shift_opened'],
        'cashier_shift_closed' => ['cashier_shift_closed'],
        'payment_created' => ['payment_created'],
        'payment_approved' => ['payment_approved'],
        'payment_rejected' => ['payment_rejected'],
        'payment_refunded' => ['payment_refunded'],
        'item_added' => ['item_added'],
        'item_deleted' => ['item_deleted'],
        'discount_updated' => ['discount_updated'],
        'tax_updated' => ['tax_updated'],
        'satusehat_retry' => ['satusehat_retry'],
        'satusehat_retry_succeeded' => ['satusehat_retry_succeeded'],
        'satusehat_retry_already_synced' => ['satusehat_retry_already_synced'],
        'satusehat_retry_in_progress' => ['satusehat_retry_in_progress'],
        'satusehat_retry_failed' => ['satusehat_retry_failed'],
        'satusehat_synced' => ['satusehat synced', 'satusehat_synced'],
        'satusehat_sync_failed' => ['satusehat_sync_failed'],
        'validated' => ['validated'],
        'password_updated' => ['password_updated'],
        'settings_updated' => ['settings_updated'],
    ];

    public function index(Request $request)
    {
        $this->authorize('view-activity-logs');

        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
            'user' => ['nullable', 'integer', 'exists:users,id'],
            'module' => [
                'nullable',
                'string',
                'in:' . implode(',', array_keys(self::MODULES)),
            ],
            'event' => [
                'nullable',
                'string',
                'in:' . implode(',', array_keys(self::EVENT_FILTERS)),
            ],
        ]);

        $activities = Activity::query();

        if (! empty($filters['date_from'])) {
            $activities->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $activities->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['user'])) {
            $activities->where('causer_id', $filters['user']);
        }

        if (! empty($filters['module'])) {
            $activities->whereIn(
                'subject_type',
                self::MODULES[$filters['module']]['subjects']
            );
        }

        if (! empty($filters['event'])) {
            $activities->whereIn(
                'event',
                self::EVENT_FILTERS[$filters['event']]
            );
        }

        if ($request->ajax()) {
            return DataTables::eloquent(
                $activities->with(['causer', 'subject'])
            )
                ->filter(function (Builder $query) use ($request) {
                    $keyword = trim((string) $request->input('search.value'));

                    if ($keyword === '') {
                        return;
                    }

                    $like = '%' . addcslashes($keyword, '\\%_') . '%';

                    $matchingEvents = collect(self::EVENT_LABELS)
                        ->filter(fn (string $label) =>
                            stripos($label, $keyword) !== false
                        )
                        ->keys()
                        ->all();

                    $matchingModules = collect(self::MODULES)
                        ->filter(fn (array $module) =>
                            stripos($module['label'], $keyword) !== false
                        )
                        ->flatMap(fn (array $module) => $module['subjects'])
                        ->values()
                        ->all();

                    $query->where(function (Builder $search) use (
                        $like,
                        $matchingEvents,
                        $matchingModules
                    ) {
                        $search
                            ->where('description', 'like', $like)
                            ->orWhere('event', 'like', $like)
                            ->orWhere('subject_id', 'like', $like)
                            ->orWhere('causer_id', 'like', $like);

                        if ($matchingEvents !== []) {
                            $search->orWhereIn('event', $matchingEvents);
                        }

                        if ($matchingModules !== []) {
                            $search->orWhereIn('subject_type', $matchingModules);
                        }

                        $search->orWhereHasMorph(
                            'causer',
                            [User::class],
                            fn (Builder $userQuery) =>
                                $userQuery->where('name', 'like', $like)
                        );

                        $search->orWhereHasMorph(
                            'subject',
                            [User::class],
                            fn (Builder $subjectQuery) =>
                                $subjectQuery->where('name', 'like', $like)
                        );

                        $search->orWhereHasMorph(
                            'subject',
                            [Polyclinic::class],
                            fn (Builder $subjectQuery) =>
                                $subjectQuery->where('name', 'like', $like)
                        );

                        $search->orWhereHasMorph(
                            'subject',
                            [Registration::class],
                            fn (Builder $subjectQuery) =>
                                $subjectQuery->where(
                                    'registration_number',
                                    'like',
                                    $like
                                )
                        );

                        $search->orWhereHasMorph(
                            'subject',
                            [Medication::class],
                            fn (Builder $subjectQuery) => $subjectQuery->where(
                                function (Builder $medicationQuery) use ($like) {
                                    $medicationQuery
                                        ->where('name', 'like', $like)
                                        ->orWhere('code', 'like', $like);
                                }
                            )
                        );

                        $search->orWhereHasMorph(
                            'subject',
                            [Doctor::class],
                            fn (Builder $subjectQuery) =>
                                $subjectQuery->whereHas(
                                    'user',
                                    fn (Builder $userQuery) =>
                                        $userQuery->where('name', 'like', $like)
                                )
                        );
                    });
                }, false)
                ->addColumn('user', function (Activity $activity) {
                    return $activity->causer?->name ?? 'System';
                })
                ->addColumn('module', function (Activity $activity) {
                    return $this->moduleLabel($activity->subject_type);
                })
                ->editColumn('event', function (Activity $activity) {
                    $event = $activity->event ?? '';

                    return sprintf(
                        '<span class="%s">%s</span>',
                        $this->eventBadgeClass($event),
                        e($this->eventLabel($event))
                    );
                })
                ->addColumn('target', function (Activity $activity) {
                    return $this->targetLabel($activity);
                })
                ->editColumn('description', function (Activity $activity) {
                    return $activity->description ?: '-';
                })
                ->editColumn('created_at', function (Activity $activity) {
                    return $activity->created_at?->format('d M Y, H:i') ?? '-';
                })
                ->rawColumns(['event'])
                ->make(true);
        }

        $summary = [
            'total' => Activity::count(),
            'today' => Activity::whereDate('created_at', today())->count(),
            'users' => Activity::whereNotNull('causer_id')
                ->distinct()
                ->count('causer_id'),
            'modules' => Activity::whereNotNull('subject_type')
                ->distinct()
                ->count('subject_type'),
        ];

        $users = User::query()
            ->whereIn(
                'id',
                Activity::query()
                    ->select('causer_id')
                    ->whereNotNull('causer_id')
                    ->distinct()
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.activity-logs.index', [
            'summary' => $summary,
            'users' => $users,
            'modules' => collect(self::MODULES)
                ->map(fn (array $module, string $key) => [
                    'value' => $key,
                    'label' => $module['label'],
                ])
                ->values(),
            'events' => collect(self::EVENT_FILTERS)
                ->map(fn (array $values, string $key) => [
                    'value' => $key,
                    'label' => $this->eventLabel($key),
                ])
                ->values(),
        ]);
    }

    private function moduleLabel(?string $subjectType): string
    {
        foreach (self::MODULES as $module) {
            if (in_array($subjectType, $module['subjects'], true)) {
                return $module['label'];
            }
        }

        return $subjectType
            ? class_basename($subjectType)
            : 'System';
    }

    private function eventLabel(string $event): string
    {
        return self::EVENT_LABELS[$event]
            ?? ucwords(str_replace(['_', '-'], ' ', $event));
    }

    private function eventBadgeClass(string $event): string
    {
        return match ($event) {
            'created',
            'restored',
            'payment_approved',
            'medication_created',
            'satusehat_retry_succeeded',
            'satusehat_retry_already_synced' =>
                'inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700',

            'updated',
            'discount_updated',
            'tax_updated',
            'medication_updated',
            'medication_status_changed' =>
                'inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700',

            'deleted',
            'force_deleted',
            'force deleted',
            'cancelled',
            'payment_rejected',
            'satusehat_retry_failed',
            'satusehat_sync_failed' =>
                'inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700',

            'payment_refunded' =>
                'inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700',

            'examined',
            'started' =>
                'inline-flex rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700',

            'satusehat_retry_in_progress' =>
                'inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700',

            default =>
                'inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700',
        };
    }

    private function targetLabel(Activity $activity): string
    {
        $subject = $activity->subject;

        if ($subject) {
            return $subject->name
                ?? $subject->registration_number
                ?? $subject->medical_record_number
                ?? (class_basename($activity->subject_type) . ' #' . $subject->getKey());
        }

        if ($activity->subject_type && $activity->subject_id) {
            return class_basename($activity->subject_type)
                . ' #' . $activity->subject_id;
        }

        return '-';
    }
}
