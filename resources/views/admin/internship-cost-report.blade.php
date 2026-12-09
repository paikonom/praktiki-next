@extends('layouts.app')

@section('title', 'Ανάλυση κόστους ΕΣΠΑ')

@section('content')
    <h1 class="h3 mb-3">Ανάλυση κόστους ΕΣΠΑ</h1>
    <p class="text-muted">Κάλυψη θέσεων και έλεγχος καταχωρισμένων αποζημιώσεων ανά τμήμα. Οι ακυρωμένες πρακτικές εμφανίζονται χωριστά και εξαιρούνται από την κάλυψη και τις αποζημιώσεις.</p>

    <form method="get" action="{{ route('admin.internship-cost-report') }}" class="row g-2 align-items-end mb-4">
        <div class="col-auto">
            <label for="year" class="form-label">Έτος πράξης</label>
            <select id="year" name="year" class="form-select">
                @foreach ($years as $option)
                    <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Προβολή</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.internship-cost-plan', ['year' => $year]) }}">Επεξεργασία πλάνου</a>
        </div>
    </form>

    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th scope="col">Τμήμα</th>
                    <th scope="col">Πλήρους</th>
                    <th scope="col">Μερικής</th>
                    <th scope="col">Κάλυψη</th>
                    <th scope="col">Άγνωστο ωράριο</th>
                    <th scope="col">Ακυρωμένες</th>
                    <th scope="col">Προϋπολογισμός</th>
                    <th scope="col">Καταχωρισμένη αποζημίωση</th>
                    <th scope="col">Καρτέλες για έλεγχο</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $row)
                    @php
                        $plan = $row['plan'];
                        $planned = $plan ? $plan->plhrous_plhthos + $plan->merikhs_plhthos : 0;
                    @endphp
                    <tr>
                        <th scope="row">
                            {{ $row['name'] }}
                            @unless ($plan)
                                <span class="d-block text-warning-emphasis fw-normal">Χωρίς πλάνο</span>
                            @endunless
                        </th>
                        <td @class(['text-nowrap', 'text-danger fw-semibold' => $plan && $row['full'] > $plan->plhrous_plhthos])>
                            {{ $row['full'] }} / {{ $plan?->plhrous_plhthos ?? '—' }}
                        </td>
                        <td @class(['text-nowrap', 'text-danger fw-semibold' => $plan && $row['part'] > $plan->merikhs_plhthos])>
                            {{ $row['part'] }} / {{ $plan?->merikhs_plhthos ?? '—' }}
                        </td>
                        <td>{{ $planned > 0 ? number_format(($row['full'] + $row['part']) * 100 / $planned, 1, ',', '.') . '%' : '—' }}</td>
                        <td>{{ $row['unknown'] }}</td>
                        <td>{{ $row['cancelled'] }}</td>
                        <td class="text-nowrap">{{ $plan ? number_format($row['budget'], 2, ',', '.') . ' €' : '—' }}</td>
                        <td class="text-nowrap">{{ number_format($row['recorded'], 2, ',', '.') }} €</td>
                        <td>{{ count($row['issues']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-muted">Δεν υπάρχουν εγγραφές για το έτος.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="h5">Αποκλίσεις και ελλείψεις ανά τμήμα</h2>
    @forelse ($departments->filter(fn ($row) => $row['issues'] !== []) as $row)
        <details class="card p-3 mb-2">
            <summary class="fw-semibold">{{ $row['name'] }} ({{ count($row['issues']) }})</summary>
            <ul class="mt-2 mb-0">
                @foreach ($row['issues'] as $issue)
                    <li class="mb-2">
                        <a href="{{ route('students.show', $issue['student']) }}">{{ $issue['student']->full_name }} #{{ $issue['student']->id }}</a>
                        <div class="small">{{ implode(' ', $issue['messages']) }}</div>
                    </li>
                @endforeach
            </ul>
        </details>
    @empty
        <p class="text-muted">Καμία απόκλιση ή έλλειψη στα στοιχεία που ελέγχθηκαν.</p>
    @endforelse
@endsection
