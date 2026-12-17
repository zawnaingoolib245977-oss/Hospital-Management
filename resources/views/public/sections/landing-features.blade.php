<!-- Features -->
<section class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @php
            $features = [
                ['Minimal Waiting Time', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                ['Online Registration', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/>'],
                ['Digital Prescriptions', '<path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h6"/>'],
                ['Private Consultation', '<circle cx="9" cy="7" r="3"/><path d="M3 21v-3a5 5 0 0 1 10 0v3M16 11h5M16 15h5"/>'],
                ['Insurance Assistance', '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>'],
                ['Patient Comfort', '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>'],
                ['Secure Records', '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>'],
                ['Appointment Reminders', '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>'],
            ];
        @endphp
        @foreach ($features as $index => [$label, $icon])
            <div class="syn-chip reveal flex items-center gap-3 border border-neutral-200 rounded-lg px-4 py-4 text-[13px] bg-white" data-delay="{{ ($index % 4) + 1 }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">{!! $icon !!}</svg>
                {{ $label }}
            </div>
        @endforeach
    </div>
</section>
