@extends('layouts.app')

@section('content')
    @php
        $seoTitle = 'Đội ngũ - '.setting('site_name', config('app.name'));
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="font-heading text-2xl font-semibold text-ink">Đội ngũ</h1>

        @if ($groups->every(fn ($group) => $group['members']->isEmpty()))
            <p class="mt-6 text-sm text-ink-muted">Chưa có thành viên nào.</p>
        @else
            @foreach ($groups as $group)
                <div class="mt-10">
                    @if ($group['label'])
                        <h2 class="font-heading text-xl font-semibold text-ink">{{ $group['label'] }}</h2>
                    @endif

                    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($group['members'] as $member)
                            @include('team::components.team-member-card', ['member' => $member])
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </section>
@endsection
