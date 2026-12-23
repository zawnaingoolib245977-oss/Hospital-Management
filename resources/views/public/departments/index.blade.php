@extends('layouts.public')

@section('title', 'Departments')

@section('content')
    <main class="mx-auto max-w-[1400px] px-5 pb-20 pt-32 md:px-10">
        <div class="mb-10 max-w-2xl">
            <p class="text-xs font-medium uppercase tracking-[.16em] text-neutral-500">Our Departments</p>
            <h1 class="mt-3 text-4xl font-medium tracking-tight md:text-5xl">Find care by department</h1>
            <p class="mt-4 text-sm leading-relaxed text-neutral-600">Explore our active hospital departments and the care they provide.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($departments as $department)
                <article data-department-id="{{ $department->id }}" class="rounded-2xl border border-neutral-200 bg-white p-6">
                    <x-department-icon :department="$department" />
                    <h2 class="mt-5 text-xl font-medium tracking-tight">{{ $department->name }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-600">{{ $department->description ?: 'Dedicated support from our medical team.' }}</p>
                </article>
            @empty
                <p class="col-span-full rounded-2xl border border-neutral-200 p-8 text-center text-sm text-neutral-500">Departments will be available soon.</p>
            @endforelse
        </div>

        @if ($departments->hasPages())
            <nav class="mt-10" aria-label="Department pages">{{ $departments->links() }}</nav>
        @endif
    </main>
@endsection
