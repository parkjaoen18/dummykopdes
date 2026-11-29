{{-- Kunci idempotency untuk form HTML: kirim ulang (double submit) tidak membuat efek ganda. --}}
<input type="hidden" name="idempotency_key" value="{{ idem_key() }}">
