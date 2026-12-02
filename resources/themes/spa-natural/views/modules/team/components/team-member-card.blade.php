<article class="flex flex-col overflow-hidden rounded-lg bg-surface">
    <a href="{{ route('team.show', $member->slug) }}" class="block">
        @if ($member->photo)
            <img src="{{ public_file_url($member->photo) }}" alt="{{ $member->name }}" class="aspect-[4/5] w-full rounded-lg object-cover" loading="lazy">
        @else
            <div
                class="flex aspect-[4/5] w-full items-center justify-center rounded-lg text-4xl font-serif font-semibold text-brand {{ $member->avatar_tone === 'a' ? 'bg-brand/10' : 'bg-earth/10' }}"
                aria-hidden="true"
            >
                {{ $member->initial }}
            </div>
        @endif

        <div class="pt-4">
            <h3 class="font-serif text-lg font-semibold text-ink">{{ $member->name }}</h3>
            <p class="mt-1 text-sm uppercase tracking-wide text-earth">{{ $member->title }}</p>

            @if ($member->short_bio)
                <p class="mt-2 text-sm text-ink-muted">{{ $member->short_bio }}</p>
            @endif
        </div>
    </a>
</article>
