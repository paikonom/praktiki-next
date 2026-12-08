@extends('layouts.app')

@section('title', 'Έλεγχος απογραφικών')

@section('content')
    <h1 class="h3 mb-4">Έλεγχος απογραφικών</h1>

    @foreach ($checks as $title => $forms)
        <details class="card p-3 mb-3" @if ($loop->first) open @endif>
            <summary class="fw-semibold">{{ $title }} ({{ $forms->count() }})</summary>
            @if ($forms->isEmpty())
                <p class="text-muted mt-2 mb-0">Καμία εγγραφή.</p>
            @else
                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Καρτέλα</th><th>Τμήμα</th><th>Απογραφικό</th><th>Αριθμός δελτίου</th><th>Υποβολή</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($forms->groupBy(fn ($form) => $form->student?->phase?->praktiki?->praxh_year ?? '')->sortKeysDesc() as $year => $yearForms)
                                <tr class="table-light">
                                    <th colspan="5">{{ $year ?: 'Χωρίς έτος πράξης' }} ({{ $yearForms->count() }})</th>
                                </tr>
                                @foreach ($yearForms as $form)
                                    <tr>
                                        <td>
                                            <a href="{{ route('students.show', ['student' => $form->student_id, 'panel' => 'questionnaires']) }}">
                                                {{ $form->student?->full_name }} #{{ $form->student_id }}
                                            </a>
                                            <span class="small text-muted">
                                                · ΑΔΤ {{ $form->student?->adt ?: '—' }} · ΑΜ {{ $form->student?->AMF ?: '—' }}
                                            </span>
                                        </td>
                                        <td>{{ $form->student?->department?->tmhma ?? '—' }}</td>
                                        <td>
                                            {{ $form->type === 'input' ? 'Εισόδου' : 'Εξόδου' }}
                                            @if (! $form->exists)
                                                <span class="text-muted">· Δεν υπάρχει δελτίο</span>
                                            @elseif ($form->status === 'cancelled')
                                                <span class="text-muted">· Ακυρωμένο</span>
                                            @elseif ($form->status === 'draft')
                                                <span class="text-muted">· Πρόχειρο</span>
                                            @endif
                                        </td>
                                        <td>{{ $form->deltio_id ?: '—' }}</td>
                                        <td>{{ $form->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details>
    @endforeach
@endsection
