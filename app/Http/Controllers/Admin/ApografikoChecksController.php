<?php

namespace App\Http\Controllers\Admin;

use App\Models\StudentApografiko;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ApografikoChecksController
{
    public function statistics(Request $request): View
    {
        $dates = $request->validate([
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $dates['from'] ?? now()->startOfMonth()->toDateString();
        $to = $dates['to'] ?? today()->toDateString();

        $until = Carbon::parse($to)->addDay()->toDateString();
        $forms = StudentApografiko::query()
            ->whereHas('student', fn ($students) => $students
                ->whereHas('phase.praktiki.funding', fn ($funding) => $funding->where('code', 'Espa'))
                ->where(fn ($dates) => $dates
                    ->where(fn ($input) => $input
                        ->where('student_apografika.type', 'input')
                        ->where('students.startDate', '>=', $from)
                        ->where('students.startDate', '<', $until))
                    ->orWhere(fn ($output) => $output
                        ->where('student_apografika.type', 'output')
                        ->where('students.endDate', '>=', $from)
                        ->where('students.endDate', '<', $until))))
            ->whereNotIn('student_apografika.status', [StudentApografiko::STATUS_DRAFT, StudentApografiko::STATUS_NOT_REQUIRED]);

        $totals = (clone $forms)
            ->join('students', 'students.id', '=', 'student_apografika.student_id')
            ->join('praktiki_phases', 'praktiki_phases.id', '=', 'students.fash_id')
            ->join('praktiki_cycles', 'praktiki_cycles.id', '=', 'praktiki_phases.praktiki_cycle_id')
            ->selectRaw("NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(praktiki_cycles.details, '$.kwdikos_OPS'))), 'null') as mis")
            ->selectRaw('student_apografika.type, student_apografika.status, COUNT(*) as total')
            ->groupBy('mis', 'student_apografika.type', 'student_apografika.status')
            ->get();
        $counts = $totals->groupBy('type');
        $countsByMis = $totals->groupBy(fn ($row) => $row->mis ?: 'Χωρίς MIS')->sortKeys();
        $inconsistent = (clone $forms)->awaitingOpsCancellation()
            ->select(['id', 'student_id', 'type', 'deltio_id', 'submitted_at'])
            ->with('student:id,fName,lName,startDate,endDate')
            ->latest('submitted_at')->get();

        return view('admin.apografiko-statistics', compact('from', 'to', 'counts', 'countsByMis', 'inconsistent'));
    }

    public function __invoke(): View
    {
        $forms = StudentApografiko::query()
            ->select(['id', 'student_id', 'type', 'status', 'deltio_id', 'submitted_at'])
            ->with([
                'student:id,fName,lName,department_id,adt,AMF,fash_id',
                'student.department:id,tmhma',
                'student.phase:id,praktiki_cycle_id',
                'student.phase.praktiki:id,praxh_year',
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        $checks = [
            'Εκκρεμεί έλεγχος ακύρωσης στον ΟΠΣ' => (clone $forms)
                ->awaitingOpsCancellation()
                ->get(),
            'Ολοκληρωμένα χωρίς αριθμό δελτίου' => (clone $forms)
                ->where('status', StudentApografiko::STATUS_COMPLETED)
                ->where(fn ($query) => $query->whereNull('deltio_id')->orWhere('deltio_id', '<=', 0))
                ->get(),
            'Σε αναμονή αποτελέσματος' => (clone $forms)
                ->whereIn('status', [StudentApografiko::STATUS_SUBMITTED, StudentApografiko::STATUS_PROCESSING])
                ->get(),
            'Αποτυχημένες υποβολές' => (clone $forms)
                ->where('status', StudentApografiko::STATUS_FAILED)
                ->get(),
        ];

        return view('admin.apografiko-checks', compact('checks'));
    }
}
