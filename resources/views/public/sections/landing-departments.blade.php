<section id="departments" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <h2 class="reveal text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">Expert care across<br />Every major specialty</h2>
        <!-- <p class="reveal max-w-[380px] text-[13px] text-neutral-600 leading-snug" data-delay="1">Departments working side by side, so patients can find the right care faster.</p> -->
    </div>

    @php
        $activeDepartments = \App\Models\Department::query()->active()->orderBy('name')->get(['id', 'name', 'description']);
        $icons = [
            '<path d="M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z"/>',
            '<path d="M9 4a3 3 0 0 0-3 3 3 3 0 0 0-2 5 3 3 0 0 0 3 4 3 3 0 0 0 5 1V4a3 3 0 0 0-3 0zM15 4a3 3 0 0 1 3 3 3 3 0 0 1 2 5 3 3 0 0 1-3 4 3 3 0 0 1-5 1"/>',
            '<path d="M12 3c3 4 6 6.5 6 10a6 6 0 0 1-12 0c0-3.5 3-6 6-10z"/>',
            '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 3 4 3 4-3 4-3M9 9h.01M15 9h.01"/>',
            '<path d="M5 19 19 5M4 16a2 2 0 1 0 4 4M16 4a2 2 0 1 0 4 4"/>',
            '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="12" cy="12" r="4"/>',
            '<circle cx="12" cy="9" r="5"/><path d="M12 14v8M9 18h6"/>',
            '<circle cx="12" cy="5" r="2"/><path d="M12 8v6l-3 6M12 14l3 6M7 11l5-3 5 3"/>',
        ];
    @endphp

    <div class="mt-12 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
        @forelse ($activeDepartments as $i => $department)
            <a href="#doctors" data-dept="{{ $department->name }}" data-delay="{{ ($i % 4) + 1 }}" class="dept-card reveal relative flex flex-col justify-between min-h-[190px] rounded-2xl border border-neutral-200 p-5 bg-white">
                <div class="dept-ic w-11 h-11 rounded-full bg-neutral-100 grid place-items-center text-[#07345F]">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">{!! $icons[$i % count($icons)] !!}</svg>
                </div>
                <div>
                    <h3 class="text-[17px] font-medium tracking-tight">{{ $department->name }}</h3>
                    <p class="text-[12px] opacity-60 mt-1 line-clamp-2">{{ $department->description ?: 'Dedicated support from our medical team.' }}</p>
                </div>
                <svg class="dept-arrow absolute top-5 right-5" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        @empty
            <div class="col-span-full rounded-2xl border border-neutral-200 bg-white px-6 py-10 text-center text-sm text-neutral-500">Departments will be available soon.</div>
        @endforelse
    </div>
</section>
