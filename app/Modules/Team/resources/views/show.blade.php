@extends('layouts.app')

@section('content')
    @php
        $seoTitle = $member->name.' - '.setting('site_name', config('app.name'));
        $seoDescription = $member->short_bio;
        $ogImageUrl = $member->photo ? public_file_url($member->photo) : null;
    @endphp

    <article class="mx-auto max-w-3xl px-4 py-10">
        <a href="{{ route('team.index') }}" class="text-sm text-accent hover:underline">&larr; Đội ngũ</a>

        @if ($member->photo)
            <img
                src="{{ public_file_url($member->photo) }}"
                alt="{{ $member->name }}"
                class="mt-6 aspect-[4/5] max-h-[60vh] w-full max-w-sm rounded-lg object-cover md:max-h-none"
            >

            <h1 class="mt-6 font-heading text-3xl font-semibold text-ink">{{ $member->name }}</h1>
            <p class="mt-1 text-ink-muted">{{ $member->title }}</p>
        @else
            <div class="mt-6 flex items-center gap-4">
                <div
                    class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full text-2xl font-heading font-semibold text-accent md:h-40 md:w-40 md:text-4xl {{ $member->avatar_tone === 'a' ? 'bg-avatar-a/10' : 'bg-avatar-b/10' }}"
                    aria-hidden="true"
                >
                    {{ $member->initial }}
                </div>

                <div>
                    <h1 class="font-heading text-3xl font-semibold text-ink">{{ $member->name }}</h1>
                    <p class="mt-1 text-ink-muted">{{ $member->title }}</p>
                </div>
            </div>
        @endif

        <div class="mt-3 flex items-center gap-4 text-sm text-ink-muted">
            @if ($member->department)
                <span>{{ $member->department }}</span>
            @endif

            @if ($member->years_experience)
                <span>{{ $member->years_experience }} năm kinh nghiệm</span>
            @endif
        </div>

        @if (! empty($member->specialties))
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($member->specialties as $specialty)
                    <span class="rounded-full bg-surface-muted px-3 py-1 text-sm text-ink">{{ $specialty }}</span>
                @endforeach
            </div>
        @endif

        @if ($member->short_bio)
            <p class="mt-6 text-ink">{{ $member->short_bio }}</p>
        @endif

        @if ($member->content)
            <div class="prose mt-6 max-w-none text-ink">
                {!! $member->safe_content !!}
            </div>
        @endif

        <x-module-slot name="team.show.actions" :context="['source' => 'team', 'item' => $member->slug]" />
    </article>
@endsection
