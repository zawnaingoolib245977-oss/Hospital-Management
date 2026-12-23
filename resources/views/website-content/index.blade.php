@extends('layouts.app')

@section('title', 'Website Content')
@section('content')
<x-crud.page-heading title="Website Content" description="Manage public website copy and publishing status." />
<div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($pages as $slug => $title)
        <a href="{{ route('role.website-content.edit', ['roleSlug' => request()->route('roleSlug'), 'page' => $slug]) }}" class="surface-card block p-5 transition hover:-translate-y-0.5">
            <h2 class="text-lg font-semibold text-[#07345F]">{{ $title }}</h2>
            <p class="mt-2 text-sm text-slate-500">Edit draft, preview, publish, or unpublish this page.</p>
        </a>
    @endforeach
</div>
@endsection
