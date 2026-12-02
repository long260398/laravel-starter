@extends('layouts.app')

@section('content')
    @php
        $seoTitle = 'Đội ngũ - '.setting('site_name', config('app.name'));
    @endphp

    {{-- Phần đầu (eyebrow/tiêu đề/intro) nằm trong màn hình đầu tiên — không gắn data-reveal, luôn hiện ngay. --}}
    <section data-theme-view="spa-natural:team.index" class="mx-auto max-w-6xl px-4 py-14">
        <p class="text-sm font-medium uppercase tracking-wide text-earth">Đội ngũ</p>
        <h1 class="mt-3 font-serif text-3xl font-semibold text-ink">Những người đồng hành cùng bạn</h1>
        <p class="mt-4 max-w-xl text-sm text-ink-muted">
            Mỗi thành viên đều được đào tạo kỹ lưỡng và tận tâm với từng khách hàng, mang đến trải nghiệm chăm sóc chu đáo nhất.
        </p>

        @if ($groups->every(fn ($group) => $group['members']->isEmpty()))
            <p class="mt-10 text-sm text-ink-muted">Chưa có thành viên nào.</p>
        @else
            @foreach ($groups as $group)
                <div class="mt-12">
                    @if ($group['label'])
                        <h2 class="font-serif text-xl font-semibold text-ink">{{ $group['label'] }}</h2>
                    @endif

                    <div class="mt-6 grid gap-10 sm:grid-cols-2 md:grid-cols-3">
                        @foreach ($group['members'] as $member)
                            @include('team::components.team-member-card', ['member' => $member])
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </section>
@endsection
