@extends('customer.layout.master')
@section('title','Thanh toán VietQR')

@section('body')
@php
    use Illuminate\Support\Str;

    // Lấy tên khách hàng từ đơn (ưu tiên user_fullname)
    $payerNameRaw = $order->user_fullname ?? $order->fullname ?? '';
    $payerName    = Str::upper(Str::ascii($payerNameRaw));

    // Nội dung CK
    $transferContent = 'ORDER-' . $order->id . ' - ' . $payerName;

    // Quy đổi USD -> VND
    $rate      = 23450;
    $amountVnd = number_format(round($order->total_price * $rate), 0, ',', '.');
@endphp

<section class="section-padding">
  <div class="my-container2">
    <h3 class="mb-3">Scan the code to make a payment</h3>
    <p class="text-muted">Order ID: <strong>#{{ $order->id }}</strong>  Customer: <strong>{{ $payerName }}</strong></p>

    <div class="row g-4 align-items-start">
      <!-- QR -->
     <div class="col-md-5">
  <div class="p-3 border rounded d-flex flex-column justify-content-center align-items-center text-center">
    <img src="{{ $qrUrl }}" alt="VietQR" style="max-width:320px;width:100%;height:auto;margin-bottom:12px;">
    <div class="small text-muted">Open your banking app ➜ Scan the code ➜ Confirm the payment</div>
  </div>
</div>

      <!-- Info + actions -->
      <div class="col-md-7">
        <div class="p-3 border rounded">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <div class="text-muted">Amount</div>
              <p><strong>{{ $amountVnd }} VND</strong></p>
            </div>
            <button class="btn btn-outline-primary btn-sm" data-copy="{{ $amountVnd }} VND" id="copyAmount">
              Copy the amount
            </button>
          </div>

          <hr>

          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <div class="text-muted">Transfer details</div>
              <p><strong>{{ $transferContent }}</strong></p>
              <div class="small text-muted">*Please keep the content unchanged for the system to reconcile.</div>
            </div>
            <button class="btn btn-outline-primary btn-sm" data-copy="{{ $transferContent }}" id="copyContent">
              Copy the content
            </button>
          </div>

          {{-- (Tuỳ chọn) Thông tin tài khoản nhận --}}
          @if(config('shop.bank_account'))
            <hr>
            <div class="row">
              <div class="col-sm-6">
                <div class="text-muted">Bank</div>
                <div class="fw-600">{{ data_get(config('shop.bank_account'), 'bank_name') }}</div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted">Account number</div>
                <div class="fw-600">{{ data_get(config('shop.bank_account'), 'account_number') }}</div>
              </div>
            </div>
            <div class="mt-1">
              <div class="text-muted">Account holder</div>
              <div class="fw-600">{{ data_get(config('shop.bank_account'), 'account_name') }}</div>
            </div>
          @endif

          <hr>

          <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('checkout.cancel', $order->id) }}" class="btn btn-light">Return to checkout</a>

           <form method="POST" action="{{ route('vietqr.confirm') }}" class="d-inline">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <button type="submit" class="btn btn-success">I have transferred</button>
            </form>
            <div class="ms-auto small text-muted">
              Automatically expires in <span id="countdown" class="fw-600">15:00</span>
            </div>
          </div>
        </div>

        <ul class="mt-3 small text-muted">
          <li>Please check the correct amount and transfer details before confirming.</li>
          <li>If you’ve transferred but not received confirmation, please contact support or send your receipt.</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<script>
  // Copy helpers
  function bindCopy(btnId) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener('click', () => {
      const text = btn.getAttribute('data-copy');
      navigator.clipboard.writeText(text).then(() => {
        const old = btn.textContent;
        btn.textContent = 'Đã sao chép ✓';
        setTimeout(() => btn.textContent = old, 1400);
      });
    });
  }
  bindCopy('copyAmount');
  bindCopy('copyContent');

  // Countdown 15 phút
  (function(){
    let seconds = 15 * 60;
    const el = document.getElementById('countdown');
    const timer = setInterval(() => {
      const m = Math.floor(seconds / 60).toString().padStart(2,'0');
      const s = (seconds % 60).toString().padStart(2,'0');
      el.textContent = `${m}:${s}`;
      seconds--;
      if (seconds < 0) {
        clearInterval(timer);
        el.textContent = '00:00';
      }
    }, 1000);
  })();
</script>

<style>
  .fw-600 { font-weight: 600; }
  .section-padding { padding: 40px 0; }
  .my-container2 { max-width: 1140px; margin: 0 auto; }
</style>
@endsection
