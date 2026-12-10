<?php

namespace App\Http\Controllers\Admin;

use App\Models\Department;
use App\Models\Funding;
use App\Models\Praktiki;
use App\Models\Student;
use App\Models\WorkflowAction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InternshipStatisticsController
{
    public function __invoke(Request $request): View
    {
        $timeFilter = $request->input('time_filter', 'dates');
        $filters = $request->validate([
            'time_filter' => ['sometimes', 'in:year,dates'],
            'year' => [Rule::excludeIf($timeFilter !== 'year'), 'required', 'string', 'exists:praktiki_cycles,praxh_year'],
            'department' => ['nullable', 'integer', 'exists:departments,id'],
            'funding' => ['nullable', 'integer', 'exists:fundings,id'],
            'host_type' => ['nullable', 'in:1,2'],
            'from' => [Rule::excludeIf($timeFilter !== 'dates'), 'nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => [Rule::excludeIf($timeFilter !== 'dates'), 'nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
            'cancelled' => ['nullable', 'in:include,exclude,only'],
            'started' => ['nullable', 'in:yes,no'],
            'completed' => ['nullable', 'in:yes'],
            'period' => [Rule::excludeIf($timeFilter !== 'dates'), 'nullable', 'in:during,started,ended'],
        ]);
        $filters += ['started' => 'yes'];
        $fundingFilter = $filters['funding'] ?? Funding::query()->where('code', 'Espa')->firstOrFail()->id;
        $cancelledFilter = $filters['cancelled'] ?? 'exclude';
        $results = null;
        $uniqueStudentCount = 0;
        $repeatedStudents = collect();
        $missingAmfCount = 0;
        $departmentGroups = collect();
        $hosts = collect();
        $practicesWithoutHostAfm = collect();
        $genderCounts = collect();
        $statusCounts = collect();
        $endedPendingCount = 0;

        if ($request->boolean('search')) {
            $query = Student::query()->with(['department', 'phase.praktiki.funding', 'provider:s_id,f_afm,f_epwnymia,dhm_idiwt_rescom']);

            $query->whereHas('phase.praktiki', fn ($practice) => $practice
                ->where('funding_id', $fundingFilter));

            if (! empty($filters['department'])) {
                $query->where('department_id', $filters['department']);
            }
            if (! empty($filters['host_type'])) {
                $query->whereHas('provider', fn ($provider) => $provider->where('dhm_idiwt_rescom', $filters['host_type']));
            }

            $query->with(['actions' => fn ($actions) => $actions
                ->where('action', 'katastash_praktikis')]);

            if (($filters['completed'] ?? null) === 'yes') {
                $query->whereHas('actions', fn ($actions) => $actions
                    ->where('action', 'katastash_praktikis')->where('status', 'completed'));
            }

            $cancelledAction = fn ($actions) => $actions->where('action', 'katastash_praktikis')->where('status', 'cancelled');

            if ($cancelledFilter === 'only') {
                $query->whereHas('actions', $cancelledAction);
            } elseif ($cancelledFilter === 'exclude') {
                $query->whereDoesntHave('actions', $cancelledAction);
            }

            if ($timeFilter === 'year') {
                $query->whereHas('phase.praktiki', fn ($practice) => $practice->where('praxh_year', $filters['year']));
            } elseif (! empty($filters['from']) && ! empty($filters['to'])) {
                $from = $filters['from'];
                $to = $filters['to'];
                $period = $filters['period'] ?? 'during';

                if ($period === 'started' || $period === 'ended') {
                    $query->whereBetween($period === 'started' ? 'startDate' : 'endDate', [$from, $to]);
                } else {
                    $query->where('startDate', '<=', $to)->where('endDate', '>=', $from);
                    $query->where(function ($overlap) use ($from, $to) {
                        $overlap->where('diakoptomeno', false)
                            ->orWhere(function ($interrupted) use ($from, $to) {
                                $interrupted->where('diakoptomeno', true)
                                    ->where(function ($segments) use ($from, $to) {
                                        $segments->where('endDate_DKPT_A', '>=', $from)
                                            ->orWhere('startDate_DKPT_B', '<=', $to);
                                    });
                            });
                    });
                }
            }

            if (! empty($filters['started'])) {
                $query->with(['documents' => fn ($documents) => $documents
                    ->whereHas('type', fn ($type) => $type->where('code', 'symf_SN_FULL'))
                    ->with('type')]);
            }

            $results = $query->orderByDesc('id')->get();

            if (! empty($filters['started'])) {
                $actionsByFunding = $results->map->fundingCode()->unique()->mapWithKeys(
                    fn (string $funding) => [$funding => WorkflowAction::activeForFunding($funding)],
                );

                $results = $results->filter(function (Student $student) use ($actionsByFunding, $filters) {
                    $action = $actionsByFunding[$student->fundingCode()]->firstWhere('code', 'symf_sgn_ready');
                    $started = $action?->isCompleteFor($student) ?? false;

                    return $started === ($filters['started'] === 'yes');
                });
            }

            $studentsByAmf = $results->toBase()
                ->filter(fn (Student $student) => trim((string) $student->AMF) !== '')
                ->groupBy(fn (Student $student) => mb_strtoupper(trim((string) $student->AMF)));
            $uniqueStudentCount = $studentsByAmf->count();
            $missingAmfCount = $results->count() - $studentsByAmf->sum(fn ($students) => $students->count());
            $repeatedStudents = $studentsByAmf->filter(fn ($students) => $students->count() > 1);
            $results->whereIn('id', $repeatedStudents->collapse()->pluck('id'))->load('apografika');

            $departmentGroups = $results->toBase()->groupBy('department_id')
                ->sortBy(fn ($students) => $students->first()->department?->tmhma);
            $statusCounts = $results->countBy(fn (Student $student) => $student->internshipStatus());
            $today = today();
            $endedPendingCount = $results->filter(fn (Student $student) => $student->internshipStatus() === 'active'
                && $student->endDate?->lt($today))->count();
            $genderCounts = $studentsByAmf->countBy(function ($students) {
                $knownGenders = $students->pluck('fylo_rescom')->map(fn ($gender) => (int) $gender)
                    ->intersect([1, 2])->unique();

                return match ($knownGenders->count()) {
                    1 => $knownGenders->first(),
                    2 => 'conflicting',
                    default => 'unknown',
                };
            });
            [$hostsWithAfm, $practicesWithoutHostAfm] = $results->toBase()->partition(
                fn (Student $student) => preg_match('/^(?:[0-9]{7}|[0-9]{9})$/D', trim((string) $student->provider?->f_afm)),
            );
            $hosts = $hostsWithAfm
                ->groupBy(fn (Student $student) => trim((string) $student->provider->f_afm))
                ->map(function ($students) {
                    $providers = $students->pluck('provider');
                    $types = $providers->pluck('dhm_idiwt_rescom')->map(fn ($type) => (int) $type)
                        ->intersect([1, 2])->unique()->values();

                    return [
                        'name' => $providers->first(fn ($provider) => filled($provider->f_epwnymia))?->f_epwnymia,
                        'type' => match ($types->count()) {
                            2 => 'Μικτός',
                            1 => $types->first() === 1 ? 'Δημόσιος' : 'Ιδιωτικός',
                            default => 'Άγνωστος',
                        },
                        'count' => $students->count(),
                        'funding_counts' => $students->countBy(fn (Student $student) => $student->fundingCode()),
                    ];
                })
                ->sortByDesc('count');
        }

        return view('admin.internship-statistics', [
            'results' => $results,
            'timeFilter' => $timeFilter,
            'years' => Praktiki::query()->distinct()->orderByDesc('praxh_year')->pluck('praxh_year'),
            'uniqueStudentCount' => $uniqueStudentCount,
            'repeatedStudents' => $repeatedStudents,
            'missingAmfCount' => $missingAmfCount,
            'startedFilter' => $filters['started'],
            'fundingFilter' => $fundingFilter,
            'cancelledFilter' => $cancelledFilter,
            'departmentGroups' => $departmentGroups,
            'genderCounts' => $genderCounts,
            'statusCounts' => $statusCounts,
            'endedPendingCount' => $endedPendingCount,
            'hosts' => $hosts,
            'practicesWithoutHostAfm' => $practicesWithoutHostAfm,
            'departments' => Department::query()->orderBy('tmhma')->pluck('tmhma', 'id'),
            'fundings' => Funding::query()->orderBy('sort_order')->pluck('name', 'id'),
        ]);
    }
}
