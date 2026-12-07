<?php

namespace App\Http\Controllers\Admin;

use App\Models\StudentApografiko;
use Illuminate\View\View;

class ApografikoChecksController
{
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
                ->where('status', StudentApografiko::STATUS_COMPLETED)
                ->where('deltio_id', '>', 0)
                ->whereHas('student.actions', fn ($actions) => $actions
                    ->where('action', 'katastash_praktikis')->where('status', 'cancelled'))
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
