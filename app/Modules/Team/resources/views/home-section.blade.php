@if ($members->isNotEmpty())
    <section class="mx-auto max-w-6xl px-4 py-10">
        <h2 class="font-heading text-2xl font-semibold text-ink">Đội ngũ</h2>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($members as $member)
                @include('team::components.team-member-card', ['member' => $member])
            @endforeach
        </div>
    </section>
@endif
