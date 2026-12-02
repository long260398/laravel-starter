<article class="flex flex-col overflow-hidden rounded-lg bg-surface shadow-sm">
    <a href="{{ route('team.show', $member->slug) }}" class="block">
        @if ($member->photo)
            <img src="{{ public_file_url($member->photo) }}" alt="{{ $member->name }}" class="aspect-[4/5] w-full object-cover" loading="lazy">
        @else
            <div
                class="flex aspect-[4/5] w-full items-center justify-center text-4xl font-heading font-semibold text-accent {{ $member->avatar_tone === 'a' ? 'bg-avatar-a/10' : 'bg-avatar-b/10' }}"
                aria-hidden="true"
            >
                {{ $member->initial }}
            </div>
        @endif

        <div class="p-4">
            <h3 class="font-heading text-lg font-semibold text-ink">{{ $member->name }}</h3>
            <p class="mt-1 text-sm text-ink-muted">{{ $member->title }}</p>

            @if ($member->short_bio)
                <p class="mt-2 text-sm text-ink-muted">{{ $member->short_bio }}</p>
            @endif
        </div>
    </a>
</article>
