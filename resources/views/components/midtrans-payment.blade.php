@props(['order'])

@if (\App\Services\MidtransService::isEnabled() && $order->total_price > 0 && ! $order->isExpired() && auth()->id() === $order->user_id)
    <div class="p-5 sm:p-6 bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard text-center space-y-3">
        <h4 class="font-display text-xl text-hf-purple-900 uppercase">
            Bayar Online
        </h4>
        <p class="text-xs sm:text-sm text-gray-600 font-sans">
            QRIS, e-wallet, atau virtual account lewat Midtrans. E-Tiket terbit otomatis setelah pembayaran berhasil, tanpa unggah bukti.
        </p>

        @if (\App\Services\MidtransService::isSandbox())
            <p class="text-xs font-bold text-rose-700 bg-rose-50 border-2 border-rose-300 rounded-xl px-3 py-2 font-sans">
                Mode uji coba (sandbox): jangan membayar dengan uang asli.
            </p>
        @endif

        @error('midtrans')
            <p class="text-xs text-rose-600 font-bold">{{ $message }}</p>
        @enderror

        <form action="{{ route('orders.midtrans', $order->booking_code) }}" method="POST">
            @csrf
            <button type="submit"
                    class="w-full py-3.5 px-6 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-base uppercase rounded-2xl border-3 border-hf-purple-900 shadow-hard btn-press">
                Bayar Sekarang
            </button>
        </form>

        @if ($order->midtrans_redirect_url)
            <a href="{{ route('midtrans.finish', ['order_id' => $order->booking_code]) }}"
               class="inline-block text-xs font-bold text-hf-purple-900 underline decoration-2">
                Sudah bayar? Cek status pembayaran
            </a>
        @endif
    </div>

    <p class="text-center text-xs font-bold text-gray-500 font-sans uppercase">atau transfer manual</p>
@endif
