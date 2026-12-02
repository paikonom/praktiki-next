@if ($student->diakoptomeno)
    Η υλοποίηση πραγματοποιείται στα διαστήματα
    [<x-pdf.value :value="$student->startDate?->format('d/m/Y')" :plain="$plain ?? false" /> –
    <x-pdf.value :value="$student->endDate_DKPT_A?->format('d/m/Y')" :plain="$plain ?? false" />]
    και
    [<x-pdf.value :value="$student->startDate_DKPT_B?->format('d/m/Y')" :plain="$plain ?? false" /> –
    <x-pdf.value :value="$student->endDate?->format('d/m/Y')" :plain="$plain ?? false" />].
@endif
