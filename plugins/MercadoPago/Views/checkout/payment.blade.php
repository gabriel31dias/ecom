<div class="mt-5" id="mercadopago-pix-form">
  <hr class="mb-4">
  <div class="checkout-black">
    <h5 class="checkout-title">{{ __('MercadoPago::common.title') }}</h5>

    {{-- Loading --}}
    <div id="mp-pix-loading" class="text-center py-4">
      <div class="spinner-border text-primary mb-3" role="status"></div>
      <p class="text-muted">Gerando seu Pix...</p>
    </div>

    {{-- QR Code + código copia e cola --}}
    <div id="mp-pix-result" class="d-none">
      <p class="mb-3">{{ __('MercadoPago::common.scan_or_copy') }}</p>

      <div class="d-flex flex-column align-items-center mb-4" style="max-width:320px;">
        <img id="mp-pix-qrcode" src="" alt="QR Code Pix" class="img-fluid border p-2 mb-3" style="max-width:260px;">

        <div class="input-group mb-2">
          <input type="text" id="mp-pix-code" class="form-control form-control-sm" readonly style="font-size:0.75rem;">
          <button class="btn btn-outline-secondary btn-sm" type="button" onclick="copyPixCode()">
            {{ __('MercadoPago::common.btn_copy') }}
          </button>
        </div>
        <small id="mp-copy-feedback" class="text-success d-none">{{ __('MercadoPago::common.copied') }}</small>
      </div>

      <div class="alert alert-info d-flex align-items-center" role="alert">
        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
        <div>{{ __('MercadoPago::common.waiting') }}</div>
      </div>
      <small class="text-muted">{{ __('MercadoPago::common.expires') }}</small>
    </div>

    {{-- Erro --}}
    <div id="mp-pix-error" class="d-none">
      <div class="alert alert-danger" id="mp-pix-error-msg"></div>
      <button class="btn btn-primary" type="button" onclick="generatePix()">Tentar novamente</button>
    </div>
  </div>
</div>

<script>
const orderNumber = @json($order->number ?? '');

function generatePix() {
  document.getElementById('mp-pix-loading').classList.remove('d-none');
  document.getElementById('mp-pix-result').classList.add('d-none');
  document.getElementById('mp-pix-error').classList.add('d-none');

  $http.post('/mercado-pago/create-pix', { order_number: orderNumber })
    .then(res => {
      document.getElementById('mp-pix-loading').classList.add('d-none');

      if (res.status === 'success') {
        const data = res.data;
        document.getElementById('mp-pix-qrcode').src = 'data:image/png;base64,' + data.qr_code_base64;
        document.getElementById('mp-pix-code').value = data.qr_code;
        document.getElementById('mp-pix-result').classList.remove('d-none');
        pollPixStatus();
      } else {
        document.getElementById('mp-pix-error-msg').textContent = res.message || '{{ __('MercadoPago::common.error_generate') }}';
        document.getElementById('mp-pix-error').classList.remove('d-none');
      }
    })
    .catch(() => {
      document.getElementById('mp-pix-loading').classList.add('d-none');
      document.getElementById('mp-pix-error-msg').textContent = '{{ __('MercadoPago::common.error_generate') }}';
      document.getElementById('mp-pix-error').classList.remove('d-none');
    });
}

function copyPixCode() {
  const code = document.getElementById('mp-pix-code');
  navigator.clipboard.writeText(code.value).then(() => {
    const fb = document.getElementById('mp-copy-feedback');
    fb.classList.remove('d-none');
    setTimeout(() => fb.classList.add('d-none'), 2000);
  });
}

function pollPixStatus() {
  const locale = "{{ locale() === system_setting('base.locale') ? 'null' : session()->get('locale') }}";
  const interval = setInterval(() => {
    $http.get('/checkout/order-status?order_number=' + orderNumber)
      .then(res => {
        if (res.data?.status === 'paid' || res.status === 'paid') {
          clearInterval(interval);
          let path = '/checkout/success?order_number=' + orderNumber;
          if (locale !== 'null') {
            path = '/' + locale + path;
          }
          location.href = path;
        }
      });
  }, 5000);
}

// Gera automaticamente ao carregar
document.addEventListener('DOMContentLoaded', function () {
  generatePix();
});
</script>
