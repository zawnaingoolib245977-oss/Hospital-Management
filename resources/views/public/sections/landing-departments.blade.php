<section id="departments" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <h2 class="reveal text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">Expert care across<br />Every major specialty</h2>
        <!-- <p class="reveal max-w-[380px] text-[13px] text-neutral-600 leading-snug" data-delay="1">Departments working side by side, so patients can find the right care faster.</p> -->
    </div>

    @php
        $activeDepartments = \App\Models\Department::query()->active()->orderBy('name')->get(['id', 'name', 'description']);
    @endphp

    <div class="mt-12 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
        @forelse ($activeDepartments as $i => $department)
            <a href="#doctors" data-dept="{{ $department->name }}" data-delay="{{ ($i % 4) + 1 }}" class="dept-card group/dept-card reveal relative flex flex-col justify-between min-h-[190px] rounded-2xl border border-neutral-200 p-5 bg-white">
                <x-department-icon :department="$department" />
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
