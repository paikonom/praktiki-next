@extends('layouts.app')

@section('title', 'Στατιστικά απογραφικών')

@section('content')
    <h1 class="h3 mb-3">Στατιστικά απογραφικών</h1>
    <p class="text-muted">Για τις πρακτικές ΕΣΠΑ, η ημερομηνία δελτίου είναι η έναρξη της πρακτικής για την είσοδο και η λήξη της για την έξοδο. Αφήστε τις ημερομηνίες κενές για αναζήτηση χωρίς χρονικό περιορισμό. Τα πρόχειρα και όσα δεν απαιτούνται εξαιρούνται.</p>

    <form method="get" action="{{ route('admin.apografiko-statistics') }}" class="row g-3 align-items-end mb-4">
        <div class="col-sm-4 col-lg-2">
            <label for="mis" class="form-label">MIS</label>
            <input id="mis" name="mis" type="text" inputmode="numeric" class="form-control" value="{{ old('mis', $mis) }}" placeholder="Όλα τα MIS">
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="from" class="form-label">Ημερομηνία δελτίου από</label>
            <input id="from" name="from" type="text" class="form-control" value="{{ old('from', $from) }}" placeholder="YYYY-MM-DD">
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="to" class="form-label">Ημερομηνία δελτίου έως</label>
            <input id="to" name="to" type="text" class="form-control" value="{{ old('to', $to) }}" placeholder="YYYY-MM-DD">
        </div>
        <div class="col-sm-auto">
            <button type="submit" class="btn btn-primary">Αναζήτηση</button>
        </div>
    </form>

    @php
        $statuses = [
            'Ολοκληρωμένα' => ['completed'],
            'Ακυρωμένα' => ['cancelled'],
            'Σε αναμονή αποτελέσματος' => ['submitted', 'processing'],
            'Αποτυχημένες υποβολές' => ['failed'],
        ];
    @endphp
    <div class="table-responsive mb-4">
        <table class="table align-middle">
            <thead>
                <tr><th scope="col">Κατάσταση</th><th scope="col">Εισόδου</th><th scope="col">Εξόδου</th></tr>
            </thead>
            <tbody>
                <tr class="fw-semibold">
                    <th scope="row">Σύνολο</th>
                    @foreach (['input', 'output'] as $type)
                        <td>{{ $counts->get($type, collect())->sum('total') }}</td>
                    @endforeach
                </tr>
                @foreach ($statuses as $label => $codes)
                    <tr>
                        <th scope="row">{{ $label }}</th>
                        @foreach (['input', 'output'] as $type)
                            @php
                                $rows = $counts->get($type, collect())->whereIn('status', $codes);
                                $total = $rows->sum('total');
                            @endphp
                            <td>
                                {{ $total }}
                                @if ($codes === ['completed'])
                                    @php
                                        $men = $rows->sum('men');
                                        $women = $rows->sum('women');
                                        $unknown = $total - $men - $women;
                                    @endphp
                                    <div class="small text-muted">
                                        {{ $men }} άνδρες · {{ $women }} γυναίκες
                                        @if ($unknown > 0)
                                            · {{ $unknown }} χωρίς καταχωρισμένο φύλο
                                        @endif
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                <tr>
                    <th scope="row">Λοιπές καταστάσεις</th>
                    @foreach (['input', 'output'] as $type)
                        <td>{{ $counts->get($type, collect())->whereNotIn('status', array_merge(...array_values($statuses)))->sum('total') }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>

    <h2 class="h5">Απογραφικά ανά MIS</h2>
    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle">
            <thead>
                <tr><th scope="col">MIS</th><th scope="col">Εισόδου</th><th scope="col">Εξόδου</th><th scope="col">Σύνολο</th></tr>
            </thead>
            <tbody>
                @forelse ($countsByMis as $mis => $forms)
                    <tr>
                        <th scope="row">{{ $mis }}</th>
                        <td>{{ $forms->where('type', 'input')->sum('total') }}</td>
                        <td>{{ $forms->where('type', 'output')->sum('total') }}</td>
                        <td>{{ $forms->sum('total') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Κανένα απογραφικό στο διάστημα.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <details class="card p-3" @if ($inconsistent->isNotEmpty()) open @endif>
        <summary class="fw-semibold">Ακυρωμένες πρακτικές με ολοκληρωμένο απογραφικό ({{ $inconsistent->count() }})</summary>
        <p class="text-muted mt-2">Δελτία με αριθμό ΟΠΣ που χρειάζονται έλεγχο ακύρωσης.</p>
        @if ($inconsistent->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Καρτέλα</th><th>Είδος</th><th>Αριθμός δελτίου</th><th>Ημερομηνία δελτίου</th><th>Υποβολή</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($inconsistent as $form)
                            <tr>
                                <td><a href="{{ route('students.show', ['student' => $form->student_id, 'panel' => 'questionnaires']) }}">{{ $form->student->full_name }} #{{ $form->student_id }}</a></td>
                                <td>{{ $form->type === 'input' ? 'Εισόδου' : 'Εξόδου' }}</td>
                                <td>{{ $form->deltio_id }}</td>
                                <td>{{ ($form->type === 'input' ? $form->student->startDate : $form->student->endDate)?->format('d/m/Y') }}</td>
                                <td>{{ $form->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </details>
@endsection
