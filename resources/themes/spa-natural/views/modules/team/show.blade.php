@extends('layouts.app')

@section('content')
    @php
        $seoTitle = $member->name.' - '.setting('site_name', config('app.name'));
        $seoDescription = $member->short_bio;
        $ogImageUrl = $member->photo ? public_file_url($member->photo) : null;
    @endphp

    {{--
        Phần đầu trang (ảnh/avatar + tên + khối thông tin chính) nằm trong màn
        hình đầu tiên — không gắn data-reveal, luôn hiện ngay.

        Có ảnh: bố cục 2 cột (ảnh trái, thông tin phải) trên desktop, xếp dọc
        trên mobile — ảnh giữ khung 4:5 nhưng giới hạn chiều cao trên mobile để
        tên vẫn thấy được mà không cần cuộn nhiều.

        Không ảnh: avatar tròn nhỏ cạnh tên (không chiếm cả cột như khung 4:5),
        khối thông tin nằm full-width ngay dưới — 2 cột không hợp khi chỉ có 1
        avatar nhỏ.
    --}}
    <article data-theme-view="spa-natural:team.show" class="mx-auto max-w-5xl px-4 py-14">
        <a href="{{ route('team.index') }}" class="text-sm text-earth hover:underline">&larr; Đội ngũ</a>

        @if ($member->photo)
            <div class="mt-6 grid gap-10 md:grid-cols-[1fr_1.4fr]">
                <div>
                    <img
                        src="{{ public_file_url($member->photo) }}"
                        alt="{{ $member->name }}"
                        class="aspect-[4/5] max-h-[60vh] w-full rounded-lg object-cover md:max-h-none"
                    >
                </div>

                <div>
                    <h1 class="font-serif text-3xl font-semibold text-ink">{{ $member->name }}</h1>
                    <p class="mt-1 text-sm uppercase tracking-wide text-earth">{{ $member->title }}</p>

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
                                <span class="rounded-full bg-surface-alt px-3 py-1 text-sm text-ink">{{ $specialty }}</span>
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
                </div>
            </div>
        @else
            <div class="mt-6 flex items-center gap-4">
                <div
                    class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full text-2xl font-serif font-semibold text-brand md:h-40 md:w-40 md:text-4xl {{ $member->avatar_tone === 'a' ? 'bg-brand/10' : 'bg-earth/10' }}"
                    aria-hidden="true"
                >
                    {{ $member->initial }}
                </div>

                <div>
                    <h1 class="font-serif text-3xl font-semibold text-ink">{{ $member->name }}</h1>
                    <p class="mt-1 text-sm uppercase tracking-wide text-earth">{{ $member->title }}</p>
                </div>
            </div>

            <div class="mt-6">
                <div class="flex items-center gap-4 text-sm text-ink-muted">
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
                            <span class="rounded-full bg-surface-alt px-3 py-1 text-sm text-ink">{{ $specialty }}</span>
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
            </div>
        @endif
    </article>
@endsection
