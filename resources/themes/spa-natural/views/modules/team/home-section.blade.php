@if ($members->isNotEmpty())
    <section data-reveal data-theme-view="spa-natural:team.home-section" class="mx-auto max-w-6xl px-4 py-14">
        <p class="text-sm font-medium uppercase tracking-wide text-earth">Đội ngũ</p>
        <h2 class="mt-3 font-serif text-3xl font-semibold text-ink">Những người đồng hành cùng bạn</h2>

        <div class="mt-10 grid gap-10 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($members as $member)
                @include('team::components.team-member-card', ['member' => $member])
            @endforeach
        </div>
    </section>
@endif
