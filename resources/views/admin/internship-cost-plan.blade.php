@extends('layouts.app')

@section('title', 'Πλάνο κόστους ΕΣΠΑ')

@section('content')
    <h1 class="h3 mb-4">Πλάνο κόστους ΕΣΠΑ</h1>

    <form method="get" action="{{ route('admin.internship-cost-plan') }}" class="row g-2 align-items-end mb-4">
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
        </div>
    </form>

    @if ($plans->isEmpty())
        <p class="text-muted">Δεν υπάρχουν εγγραφές πλάνου κόστους.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th scope="col">Τμήμα</th>
                        @foreach ($fields as $label)
                            <th scope="col">{{ $label }}</th>
                        @endforeach
                        <th scope="col">Ενέργεια</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($plans as $plan)
                        @php($formId = 'cost-plan-'.$plan->ak_id)
                        <tr>
                            <th scope="row">{{ $plan->tmhma ?? $plan->tmhma_id }}</th>
                            @foreach ($fields as $field => $label)
                                <td style="min-width: 7rem">
                                    <input type="number" name="{{ $field }}" form="{{ $formId }}"
                                           aria-label="{{ $label }} · {{ $plan->tmhma ?? $plan->tmhma_id }}"
                                           class="form-control form-control-sm @error($field, $formId) is-invalid @enderror"
                                           value="{{ $errors->getBag($formId)->any() ? old($field) : $plan->$field }}"
                                           min="0" step="{{ str_ends_with($field, '_plhthos') ? '1' : 'any' }}" required>
                                    @error($field, $formId)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>
                            @endforeach
                            <td>
                                <form id="{{ $formId }}" method="post" action="{{ route('admin.internship-cost-plan.update', $plan->ak_id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Αποθήκευση</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
