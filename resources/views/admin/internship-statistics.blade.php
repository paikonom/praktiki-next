@extends('layouts.app')

@section('title', 'Στατιστικά πρακτικής')

@section('content')
    <h1 class="h3 mb-4">Στατιστικά πρακτικής</h1>
    <form method="get" action="{{ route('admin.internship-statistics') }}" class="card p-3 p-md-4 mb-4">
        <input type="hidden" name="search" value="1">
        <div class="row g-3">
            @foreach ([
                'department' => ['Τμήμα', $departments],
                'funding' => ['Χρηματοδότηση', $fundings],
                'cancelled' => ['Ακυρωμένες πρακτικές', ['include' => 'Να περιλαμβάνονται', 'exclude' => 'Να εξαιρούνται', 'only' => 'Μόνο ακυρωμένες']],
                'started' => ['Έχει ξεκινήσει (ενέργεια τελικού συμφωνητικού)', ['yes' => 'Ναι', 'no' => 'Όχι']],
                'completed' => ['Ολοκλήρωση πρακτικής (ενέργεια)', ['yes' => 'Μόνο ολοκληρωμένες']],
                'host_type' => ['Τύπος φορέα', [1 => 'Δημόσιος', 2 => 'Ιδιωτικός']],
            ] as $field => [$label, $options])
                @php
                    $selected = ['started' => $startedFilter, 'cancelled' => $cancelledFilter, 'funding' => $fundingFilter][$field] ?? request($field);
                @endphp
                <div class="col-sm-6 col-xl-4">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <select class="form-select" name="{{ $field }}" id="{{ $field }}">
                        @if (! in_array($field, ['cancelled', 'funding'], true))
                            <option value="">Όλα</option>
                        @endif
                        @foreach ($options as $value => $text)
                            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>

        <fieldset class="border-top mt-4 pt-3">
            <legend class="float-none w-auto fs-6 fw-semibold mb-2">Χρονικό φίλτρο</legend>
            <div class="mb-3">
                <label for="time-filter" class="form-label">Φίλτρο βάσει</label>
                <select id="time-filter" name="time_filter" class="form-select w-auto">
                    <option value="dates" @selected($timeFilter === 'dates')>Διαστήματος ημερομηνιών</option>
                    <option value="year" @selected($timeFilter === 'year')>Έτους πράξης</option>
                </select>
            </div>

            <div id="year-fields" @if ($timeFilter !== 'year') hidden @endif>
                <label for="year" class="form-label">Έτος πράξης</label>
                <select id="year" name="year" class="form-select w-auto" required @disabled($timeFilter !== 'year')>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected(request('year', $years->first()) === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                @error('year')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div id="date-fields" @if ($timeFilter !== 'dates') hidden @endif>
                <div class="row g-3">
                    @foreach (['from' => 'Από', 'to' => 'Έως'] as $field => $label)
                        <div class="col-6 col-lg-3">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" type="text" name="{{ $field }}" id="{{ $field }}" placeholder="YYYY-MM-DD" value="{{ request($field) }}" @disabled($timeFilter !== 'dates')>
                            @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="period">Τι μετράμε στο διάστημα;</label>
                        <select class="form-select" id="period" name="period" aria-describedby="period-help" @disabled($timeFilter !== 'dates' || ! request()->filled(['from', 'to']))>
                            @foreach (['during' => 'Έκαναν πρακτική μέσα στο διάστημα', 'started' => 'Ξεκίνησαν μέσα στο διάστημα', 'ended' => 'Έληξαν μέσα στο διάστημα'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('period', 'during') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-text" id="period-help">Συμπληρώστε «Από» και «Έως» για να ενεργοποιήσετε το χρονικό φίλτρο.</div>
            </div>
        </fieldset>
        <div class="d-grid d-sm-flex justify-content-sm-end mt-3">
            <button type="submit" class="btn btn-primary px-4">Αναζήτηση</button>
        </div>
    </form>

    @if ($results !== null)
        <div class="row g-3 mb-3">
            <section class="col-lg-7">
                <div class="card h-100 p-3">
                    <h2 class="h6">Εγγραφές πρακτικής</h2>
                    <ul class="list-inline mb-3">
                        <li class="list-inline-item me-3"><strong>{{ $results->count() }}</strong> εγγραφές πρακτικής</li>
                        @if ($missingAmfCount > 0)
                            <li class="list-inline-item me-3"><strong>{{ $missingAmfCount }}</strong> εγγραφές χωρίς ΑΜ</li>
                        @endif
                        <li class="list-inline-item me-3"><strong>{{ $departmentGroups->except('')->count() }}</strong> τμήματα</li>
                        <li class="list-inline-item me-3"><strong>{{ $hosts->count() }}</strong> μοναδικοί φορείς βάσει ΑΦΜ</li>
                    </ul>
                    @php
                        $hoursCounts = $results->countBy(fn ($student) => $student->wresPerWeek ?? 'unknown');
                    @endphp
                    <p class="mb-3">
                        <strong>{{ $hoursCounts->get(40, 0) }}</strong> πλήρους ·
                        <strong>{{ $hoursCounts->get(20, 0) }}</strong> μερικής
                    </p>
                    <p class="mb-3">
                        <strong>{{ $statusCounts->get('completed', 0) }}</strong> ολοκληρώθηκαν ·
                        <strong>{{ $statusCounts->get('active', 0) }}</strong> ενεργές
                        (<strong>{{ $endedPendingCount }}</strong> πέρασαν τη λήξη και εκκρεμεί η ολοκλήρωση) ·
                        <strong>{{ $statusCounts->get('cancelled', 0) }}</strong> ακυρώθηκαν
                    </p>
                    @if ($results->isNotEmpty())
                        <ul class="list-inline mb-3">
                            @foreach ($results->countBy(fn ($student) => $student->phase?->praktiki?->praxh_year ?: 'Χωρίς έτος')->sortKeysDesc() as $year => $count)
                                <li class="list-inline-item me-3">{{ $year }} <strong>({{ $count }})</strong></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
            <section class="col-lg-5">
                <div class="card h-100 p-3">
                    <h2 class="h6">Μοναδικοί φοιτητές βάσει ΑΜ</h2>
                    <p class="fs-4 fw-semibold mb-2">{{ $uniqueStudentCount }}</p>
                    <ul class="list-inline mb-0">
                        <li class="list-inline-item"><strong>{{ $genderCounts->get(1, 0) }}</strong> άνδρες</li>
                        <li class="list-inline-item"><strong>{{ $genderCounts->get(2, 0) }}</strong> γυναίκες</li>
                        @if ($genderCounts->get('unknown', 0) > 0)
                            <li class="list-inline-item"><strong>{{ $genderCounts->get('unknown') }}</strong> χωρίς καταχωρισμένο φύλο</li>
                        @endif
                        @if ($genderCounts->get('conflicting', 0) > 0)
                            <li class="list-inline-item"><strong>{{ $genderCounts->get('conflicting') }}</strong> με αντικρουόμενες τιμές φύλου</li>
                        @endif
                    </ul>
                </div>
            </section>
        </div>
        @php
            $hostCounts = $hosts->countBy('type');
            [$regularHosts, $problemHosts] = $hosts->partition(
                fn ($host) => filled($host['name']) && in_array($host['type'], ['Δημόσιος', 'Ιδιωτικός'], true)
            );
        @endphp
        <p class="mb-3">
            <strong>{{ $hostCounts->get('Δημόσιος', 0) }}</strong> δημόσιοι ·
            <strong>{{ $hostCounts->get('Ιδιωτικός', 0) }}</strong> ιδιωτικοί ·
            <strong>{{ $hostCounts->get('Μικτός', 0) }}</strong> με αντικρουόμενο τύπο ·
            <strong>{{ $hostCounts->get('Άγνωστος', 0) }}</strong> άγνωστου τύπου
        </p>

        @foreach (['Σύνοψη ανά φορέα' => $regularHosts, 'Φορείς με πιθανά προβλήματα' => $problemHosts] as $title => $hostRows)
            <details class="mb-3">
                <summary class="fw-semibold">{{ $title }} ({{ $hostRows->count() + ($loop->last ? $practicesWithoutHostAfm->count() : 0) }})</summary>
                @if ($hostRows->isNotEmpty())
                    <div class="table-responsive mt-2">
                        <table class="table table-sm">
                            <thead><tr><th>Φορέας</th><th>ΑΦΜ</th><th>Τύπος</th><th>ΕΣΠΑ</th><th>Ίδρυμα</th><th>Φορέας Υποδοχής</th><th>Σύνολο πρακτικών</th></tr></thead>
                            <tbody>
                                @foreach ($hostRows as $afm => $host)
                                    <tr>
                                        <td>{{ $host['name'] ?: 'Χωρίς επωνυμία' }}</td>
                                        <td>{{ $afm }}</td>
                                        <td>{{ $host['type'] }}</td>
                                        <td>{{ $host['funding_counts']->get('Espa', 0) }}</td>
                                        <td>{{ $host['funding_counts']->get('Institution', 0) }}</td>
                                        <td>{{ $host['funding_counts']->get('InternshipProvider', 0) }}</td>
                                        <td>{{ $host['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($loop->last && $practicesWithoutHostAfm->isNotEmpty())
                    <p class="mt-2 mb-1">{{ $practicesWithoutHostAfm->count() }} πρακτικές χωρίς ΑΦΜ φορέα σε μορφή 7 ή 9 ψηφίων</p>
                    <ul>
                        @foreach ($practicesWithoutHostAfm as $student)
                            <li>
                                <a href="{{ route('students.show', $student) }}">{{ $student->full_name ?: $student->id }}</a>
                                · {{ $student->provider?->f_epwnymia ?: 'Χωρίς επωνυμία' }}
                                · ΑΦΜ {{ $student->provider?->f_afm ?: '—' }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </details>
        @endforeach
        <details class="mb-3">
            <summary class="fw-semibold">ΑΜ με πολλαπλές εγγραφές ({{ $repeatedStudents->count() }})</summary>
            @if ($repeatedStudents->isEmpty())
                <p class="text-muted mt-2">Κάθε ΑΜ εμφανίζεται μία φορά στα αποτελέσματα.</p>
            @else
                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr><th>Καρτέλα</th><th>Τμήμα / Έτος</th><th>Φορέας</th><th>Έναρξη / Λήξη</th><th>Κατάσταση</th><th>Απογραφικό εισόδου</th><th>Απογραφικό εξόδου</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($repeatedStudents as $amf => $students)
                                <tr class="table-light">
                                    <th colspan="7">ΑΜ {{ $amf }} · {{ $students->count() }} εγγραφές</th>
                                </tr>
                                @foreach ($students->sortBy('startDate') as $student)
                                    <tr>
                                        <td><a href="{{ route('students.show', $student) }}">{{ $student->full_name ?: 'Καρτέλα' }} · #{{ $student->id }}</a></td>
                                        <td>{{ $student->department?->tmhma ?? '—' }}<br>{{ $student->phase?->praktiki?->praxh_year ?? '—' }}</td>
                                        <td>{{ $student->provider?->f_epwnymia ?: '—' }}<br><small>ΑΦΜ {{ $student->provider?->f_afm ?: '—' }}</small></td>
                                        <td class="text-nowrap">{{ $student->startDate?->format('d/m/Y') ?? '—' }} / {{ $student->endDate?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ ['active' => 'Ενεργή', 'completed' => 'Ολοκληρώθηκε', 'cancelled' => 'Ακυρώθηκε'][$student->internshipStatus()] ?? $student->internshipStatus() }}</td>
                                        @foreach (['input', 'output'] as $type)
                                            @php
                                                $status = $student->apografika->firstWhere('type', $type)?->status;
                                            @endphp
                                            <td>{{ ['completed' => 'Ολοκληρώθηκε', 'not_required' => 'Δεν απαιτείται', 'draft' => 'Πρόχειρο', 'processing' => 'Σε επεξεργασία', 'failed' => 'Απέτυχε', 'cancelled' => 'Ακυρώθηκε'][$status ?? ''] ?? $status ?? 'Χωρίς εγγραφή' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details>

        @foreach ($departmentGroups as $students)
            @php
                $departmentHours = $students->countBy(fn ($student) => $student->wresPerWeek ?? 'unknown');
            @endphp
            <details class="card p-3 mb-2">
                <summary class="fw-semibold">
                    {{ $students->first()->department?->tmhma ?? 'Χωρίς τμήμα' }} ({{ $students->count() }})
                    <span class="d-block ms-3 small fw-normal text-muted">
                        {{ $departmentHours->get(40, 0) }} πλήρους · {{ $departmentHours->get(20, 0) }} μερικής
                    </span>
                </summary>

                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Φοιτητής/τρια</th><th>Απασχόληση</th><th>Έτος</th><th>Χρηματοδότηση</th><th>Έναρξη</th><th>Λήξη</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                <tr>
                                    <td><a href="{{ route('students.show', $student) }}">{{ $student->full_name ?: $student->AMF ?: $student->id }}</a></td>
                                    <td>{{ [40 => 'Πλήρης', 20 => 'Μερική'][$student->wresPerWeek ?? 0] ?? '—' }}</td>
                                    <td>{{ $student->phase?->praktiki?->praxh_year }}</td>
                                    <td>{{ $student->phase?->praktiki?->funding?->name }}</td>
                                    <td>{{ $student->startDate?->format('d/m/Y') }}</td>
                                    <td>{{ $student->endDate?->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endforeach
    @endif
@endsection

@push('scripts')
    <script>
        const timeFilter = document.getElementById('time-filter');
        const year = document.getElementById('year');
        const from = document.getElementById('from');
        const to = document.getElementById('to');
        const period = document.getElementById('period');

        function updatePeriodFilter() {
            const byYear = timeFilter.value === 'year';
            document.getElementById('year-fields').hidden = !byYear;
            document.getElementById('date-fields').hidden = byYear;
            year.disabled = !byYear;
            from.disabled = to.disabled = byYear;
            period.disabled = byYear || !from.value.trim() || !to.value.trim();
            document.getElementById('period-help').hidden = !period.disabled;
        }

        for (const dateField of [from, to]) {
            dateField.addEventListener('input', updatePeriodFilter);
            dateField.addEventListener('change', updatePeriodFilter);
        }

        timeFilter.addEventListener('change', updatePeriodFilter);
        window.addEventListener('pageshow', updatePeriodFilter);
        updatePeriodFilter();
    </script>
@endpush
