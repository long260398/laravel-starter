{{--
    Toast dùng cho thông báo thành công/lỗi của form public (Liên hệ, Đặt lịch...).
    Trạng thái ẩn ban đầu chỉ áp dụng khi <html> có class "js" (CSS "html.js
    [data-toast]", xem css/app.css mỗi theme) — không có JS thì toast hiện bình
    thường, không bao giờ kẹt vô hình. `initToasts()` trong
    resources/themes/default/js/app.js (được mọi theme import) thêm class
    "is-shown" để hiện, và chỉ tự ẩn toast thành công (lỗi phải đọc, không tự ẩn);
    di chuột/focus vào toast tạm dừng đếm giờ.
--}}
@props(['type' => 'success', 'message' => null])

@if (filled($message))
    <div
        data-toast
        data-toast-timeout="{{ $type === 'error' ? 0 : 6000 }}"
        role="{{ $type === 'error' ? 'alert' : 'status' }}"
        aria-live="{{ $type === 'error' ? 'assertive' : 'polite' }}"
        class="pointer-events-none fixed inset-x-4 top-4 z-50 flex justify-center sm:inset-x-auto sm:right-4 sm:justify-end"
    >
        <div
            class="pointer-events-auto flex max-w-sm items-start gap-3 rounded-md px-4 py-3 text-sm shadow-lg
                {{ $type === 'error' ? 'bg-red-600 text-white' : 'bg-green-600 text-white' }}"
        >
            <p class="flex-1">{{ $message }}</p>
            <button type="button" data-toast-close aria-label="Đóng" class="shrink-0 text-white/80 hover:text-white">&times;</button>
        </div>
    </div>
@endif
