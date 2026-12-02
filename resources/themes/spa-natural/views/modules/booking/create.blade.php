@extends('layouts.app')

@section('content')
    @php
        $seoTitle = 'Đặt lịch - '.setting('site_name', config('app.name'));
    @endphp

    <section class="mx-auto max-w-4xl px-4 py-14">
        <p class="text-sm font-medium uppercase tracking-wide text-earth">Đặt lịch</p>
        <h1 class="mt-3 font-serif text-3xl font-semibold text-ink">Đặt một khoảng lặng cho riêng bạn</h1>

        <x-toast type="success" :message="session('booking_success')" />
        <x-toast type="error" :message="$errors->any() ? 'Vui lòng kiểm tra lại thông tin bên dưới.' : null" />

        <div class="mt-8 flex flex-col gap-8 lg:flex-row lg:items-start">
            <aside class="order-1 rounded-xl border border-line bg-card px-5 py-5 text-sm text-ink lg:order-2 lg:w-72 lg:shrink-0">
                <p class="font-serif text-base font-semibold text-ink">Cần hỗ trợ nhanh?</p>

                @if (setting('hotline'))
                    <p class="mt-3">
                        <a href="tel:{{ preg_replace('/\D/', '', setting('hotline')) }}" class="font-medium text-brand hover:text-brand-dark">
                            Hotline: {{ setting('hotline') }}
                        </a>
                    </p>
                @endif

                @if (setting('zalo_url'))
                    <p class="mt-2">
                        <a
                            href="{{ setting('zalo_url') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-full bg-brand px-4 py-1.5 text-xs font-medium text-white hover:bg-brand-dark"
                        >
                            Chat Zalo
                        </a>
                    </p>
                @endif

                @if (setting('working_hours'))
                    <p class="mt-3 text-ink-muted">Giờ mở cửa: {{ setting('working_hours') }}</p>
                @endif

                <p class="mt-3 text-ink-muted">Chúng tôi sẽ gọi xác nhận lịch trong giờ làm việc.</p>
            </aside>

            <form method="POST" action="{{ route('booking.store') }}" class="order-2 flex-1 space-y-5 lg:order-1">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-ink">Họ tên <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-ink">Số điện thoại <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                        class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($showEmailField)
                    <div>
                        <label for="email" class="block text-sm font-medium text-ink">Email <span class="text-ink-muted">(không bắt buộc)</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                        @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                @if (! empty($bookableSources))
                    <div>
                        <label for="bookable_item" class="block text-sm font-medium text-ink">Dịch vụ</label>
                        <select id="bookable_item" name="bookable_item"
                            class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                            <option value="">— Không chọn —</option>
                            @foreach ($bookableSources as $sourceKey => $group)
                                <optgroup label="{{ $group['label'] }}">
                                    @foreach ($group['items'] as $option)
                                        @php $value = "{$sourceKey}:{$option['slug']}"; @endphp
                                        <option value="{{ $value }}" @selected(old('bookable_item', $prefill ? "{$prefill['source']}:{$prefill['item']}" : null) === $value)>
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('bookable_item')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="preferred_date" class="block text-sm font-medium text-ink">Ngày mong muốn <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input type="date" id="preferred_date" name="preferred_date" value="{{ old('preferred_date') }}"
                            min="{{ $minDate }}" max="{{ $maxDate }}" required
                            class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                        @error('preferred_date')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <p id="preferred-date-display" class="mt-1 text-xs text-ink-muted" aria-live="polite"></p>
                        <script>
                            (function () {
                                var input = document.getElementById('preferred_date');
                                var display = document.getElementById('preferred-date-display');

                                if (! input || ! display) {
                                    return;
                                }

                                var weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

                                function render() {
                                    var parts = input.value.split('-');

                                    if (parts.length !== 3) {
                                        display.textContent = '';

                                        return;
                                    }

                                    var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));

                                    if (isNaN(date.getTime())) {
                                        display.textContent = '';

                                        return;
                                    }

                                    display.textContent = weekdays[date.getDay()] + ', ' + parts[2] + '/' + parts[1] + '/' + parts[0];
                                }

                                input.addEventListener('input', render);
                                render();
                            })();
                        </script>
                    </div>

                    <div>
                        <label for="time_slot" class="block text-sm font-medium text-ink">Khung giờ <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="time_slot" name="time_slot" required
                            class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                            <option value="">— Chọn khung giờ —</option>
                            @foreach ($timeSlots as $slotKey => $slotLabel)
                                <option value="{{ $slotKey }}" @selected(old('time_slot') === $slotKey)>{{ $slotLabel }}</option>
                            @endforeach
                        </select>
                        @error('time_slot')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="party_size" class="block text-sm font-medium text-ink">Số người</label>
                    <input type="number" id="party_size" name="party_size" value="{{ old('party_size', 1) }}" min="1" max="10" required
                        class="mt-1 block w-24 rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">
                    @error('party_size')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="note" class="block text-sm font-medium text-ink">Ghi chú</label>
                    <textarea id="note" name="note" rows="4"
                        class="mt-1 block w-full rounded-xl border border-line bg-card px-3 py-2 text-sm focus:border-brand focus:outline-none">{{ old('note') }}</textarea>
                    @error('note')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Honeypot: trường bẫy bot, phải để trống. Ẩn bằng CSS (không dùng type="hidden") để các trình
                đọc tự động điền form vẫn "thấy" field và mắc bẫy, nhưng người dùng thật không nhìn/focus tới. --}}
                <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
                    <label for="{{ $honeypotField }}">Website</label>
                    <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
                </div>

                <input type="hidden" name="{{ $tokenField }}" value="{{ $formToken }}">

                <button type="submit" class="rounded-full bg-brand px-6 py-2.5 text-sm font-medium text-white transition hover:bg-brand-dark">
                    Gửi yêu cầu đặt lịch
                </button>
            </form>
        </div>
    </section>
@endsection
