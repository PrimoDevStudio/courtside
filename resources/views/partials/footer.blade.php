@php
    $s = \App\Support\Settings::all();
    $items = array_filter([
        'Estate office' => $s['office_hours'] ? e($s['office_hours']).($s['contact_phone'] ? '<br>'.e($s['contact_phone']) : '') : ($s['contact_phone'] ? e($s['contact_phone']) : null),
        'Email' => $s['contact_email'] ? '<a href="mailto:'.e($s['contact_email']).'" class="underline underline-offset-2">'.e($s['contact_email']).'</a>' : null,
        'House rules' => $s['house_rules'] ? '<span class="text-muted">'.nl2br(e($s['house_rules'])).'</span>' : null,
    ]);
@endphp
@if ($items)
    <footer class="border-t border-line bg-white mt-16">
        <div class="shell grid gap-6 py-8 sm:grid-cols-3 text-[14px]">
            @foreach ($items as $label => $html)
                <div>
                    <div class="kicker">{{ $label }}</div>
                    <div class="mt-2">{!! $html !!}</div>
                </div>
            @endforeach
        </div>
    </footer>
@endif
