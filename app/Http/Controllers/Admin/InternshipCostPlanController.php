<?php

namespace App\Http\Controllers\Admin;

use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InternshipCostPlanController
{
    private const FIELDS = [
        'plhrous_plhthos' => 'Θέσεις πλήρους',
        'plhrous_mhnes' => 'Μήνες πλήρους',
        'plhrous_apoz' => 'Μηνιαία αποζημίωση πλήρους (€)',
        'merikhs_plhthos' => 'Θέσεις μερικής',
        'merikhs_mhnes' => 'Μήνες μερικής',
        'merikhs_apoz' => 'Μηνιαία αποζημίωση μερικής (€)',
    ];

    public function index(Request $request): View
    {
        return view('admin.internship-cost-plan', $this->planData($request) + ['fields' => self::FIELDS]);
    }

    public function report(Request $request): View
    {
        $data = $this->planData($request);
        $plans = $data['plans']->keyBy('tmhma_id');
        $students = Student::query()
            ->select(['id', 'fName', 'lName', 'department_id', 'wresPerWeek', 'payPerMonth',
                'payTotal', 'startDate', 'endDate', 'diakoptomeno', 'endDate_DKPT_A', 'startDate_DKPT_B'])
            ->whereHas('phase.praktiki', fn ($cycle) => $cycle->where('praxh_year', $data['year'])
                ->whereHas('funding', fn ($funding) => $funding->where('code', 'Espa')))
            ->with(['department:id,atlasId,tmhma', 'actions' => fn ($actions) => $actions
                ->where('action', 'katastash_praktikis')])
            ->orderBy('lName')
            ->get()
            ->groupBy(fn (Student $student) => $student->department?->atlasId ?? 0);

        $departments = $plans->keys()->merge($students->keys())->unique()->map(function ($code) use ($plans, $students) {
            $plan = $plans->get($code);
            $practices = $students->get($code, collect());
            $eligible = $practices->reject(fn (Student $student) => $student->isCancelled());
            $full = $eligible->whereStrict('wresPerWeek', 40)->count();
            $part = $eligible->whereStrict('wresPerWeek', 20)->count();
            $issues = [];

            foreach ($eligible as $student) {
                $messages = $this->checkPractice($student, $plan);

                if ($messages !== []) {
                    $issues[] = ['student' => $student, 'messages' => $messages];
                }
            }

            return [
                'name' => $plan?->tmhma ?? $practices->first()?->department?->tmhma ?? ($code ?: 'Χωρίς τμήμα'),
                'plan' => $plan,
                'full' => $full,
                'part' => $part,
                'unknown' => $eligible->count() - $full - $part,
                'cancelled' => $practices->count() - $eligible->count(),
                'budget' => $plan ? $plan->plhrous_plhthos * $plan->plhrous_mhnes * $plan->plhrous_apoz
                    + $plan->merikhs_plhthos * $plan->merikhs_mhnes * $plan->merikhs_apoz : null,
                'recorded' => $eligible->sum('payTotal'),
                'issues' => $issues,
            ];
        });

        return view('admin.internship-cost-report', [
            'years' => $data['years'],
            'year' => $data['year'],
            'departments' => $departments,
        ]);
    }

    private function checkPractice(Student $student, ?object $plan): array
    {
        $prefix = match ($student->wresPerWeek) {
            40 => 'plhrous',
            20 => 'merikhs',
            default => null,
        };
        $messages = [];

        if ($prefix === null) {
            $messages[] = 'Δεν έχουν οριστεί 20 ή 40 ώρες ανά εβδομάδα.';
        }

        $days = $student->durationDays;
        if ($days === null || $days <= 0 || ($student->diakoptomeno && (! $student->endDate_DKPT_A || ! $student->startDate_DKPT_B))) {
            $messages[] = 'Λείπουν ή δεν είναι έγκυρες οι ημερομηνίες της πρακτικής.';
            $days = null;
        }

        if ($student->payPerMonth === null || $student->payTotal === null) {
            $messages[] = 'Λείπει η μηνιαία ή η συνολική αποζημίωση.';
        }

        if ($plan !== null && $prefix !== null) {
            $months = $plan->{$prefix.'_mhnes'};
            $rate = $plan->{$prefix.'_apoz'};
            $duration = $days === null ? null : round($days / 15) / 2;

            if ($duration !== null && $duration != $months) {
                $messages[] = "Διάρκεια {$duration} μήνες ({$days} ημέρες), με πρόβλεψη {$months} μήνες.";
            }
            if ($student->payPerMonth !== null && round((float) $student->payPerMonth, 2) !== round((float) $rate, 2)) {
                $messages[] = "Μηνιαία αποζημίωση {$student->payPerMonth} €, με πρόβλεψη {$rate} €.";
            }
            $expected = round($months * $rate, 2);
            if ($student->payTotal !== null && round((float) $student->payTotal, 2) !== $expected) {
                $messages[] = "Συνολική αποζημίωση {$student->payTotal} €, με πρόβλεψη {$expected} €.";
            }
        }

        return $messages;
    }

    private function planData(Request $request): array
    {
        $years = DB::table('analysh_kostous')->distinct()->orderByDesc('praxh_year')->pluck('praxh_year');
        $year = $request->input('year');
        if (! $years->containsStrict($year)) {
            $year = $years->first();
        }

        $plans = DB::table('analysh_kostous as plan')
            ->leftJoin('departments as department', 'department.atlasId', '=', 'plan.tmhma_id')
            ->where('plan.praxh_year', $year)
            ->orderBy('department.tmhma')
            ->orderBy('plan.tmhma_id')
            ->get(['plan.*', 'department.tmhma']);

        return compact('years', 'year', 'plans');
    }

    public function update(Request $request, int $plan): RedirectResponse
    {
        $query = DB::table('analysh_kostous')->where('ak_id', $plan);
        $year = $query->value('praxh_year');
        abort_if($year === null, 404);

        $rules = [];
        foreach (array_keys(self::FIELDS) as $field) {
            $rules[$field] = str_ends_with($field, '_plhthos')
                ? ['required', 'integer', 'min:0', 'max:2147483647']
                : ['required', 'numeric', 'min:0', 'max:9999999'];
        }

        $values = $request->validateWithBag("cost-plan-{$plan}", $rules, [], self::FIELDS);
        $query->update($values);

        return redirect()->route('admin.internship-cost-plan', ['year' => $year])
            ->with('success', 'Το πλάνο του τμήματος αποθηκεύτηκε.');
    }
}
