<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <title>Pembayaran Midtrans | TaniMart</title>

    <link rel="icon"
          href="{{ asset('favicon.svg') }}"
          type="image/svg+xml">

    <link rel="stylesheet"
          href="{{ asset('css/tanimart.css') }}">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            margin: 0;
            background: #effdf1;
            color: #254331;
        }

        .payment-container {
            width: min(92%, 720px);
            margin: 48px auto 80px;
        }

        .payment-card {
            background: white;
            border: 1px solid #e2ece5;
            border-radius: 22px;
            padding: 30px;
            box-shadow: 0 8px 30px rgba(4, 68, 44, .06);
        }

        .payment-card h1 {
            font-size: 25px;
            margin: 0 0 10px;
            color: #04442c;
        }

        .payment-description {
            color: #708575;
            font-size: 13px;
            line-height: 1.8;
        }

        .payment-detail {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            margin: 18px 0;
            font-size: 13px;
        }

        .payment-detail strong {
            text-align: right;
        }

        .payment-total {
            border-top: 1px solid #e5eee7;
            padding-top: 21px;
            margin-top: 22px;
            font-size: 19px;
        }

        .payment-total strong {
            color: #245c42;
            font-size: 24px;
        }

        .payment-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: #245c42;
            color: white;
            border: 0;
            border-radius: 999px;
            padding: 15px 20px;
            font-weight: 800;
            cursor: pointer;
            margin-top: 14px;
            text-decoration: none;
            box-sizing: border-box;
        }

        .payment-btn:hover {
            background: #04442c;
            color: white;
        }

        .payment-btn.secondary {
            background: #e6f3e9;
            color: #245c42;
        }

        .payment-notice {
            border-radius: 12px;
            padding: 13px;
            margin: 16px 0;
            background: #eaf6ed;
            color: #315b3d;
            font-size: 12px;
            line-height: 1.7;
        }

        .payment-notice.error {
            background: #fff0ed;
            color: #a23628;
        }

        .payment-btn:disabled {
            opacity: .55;
            cursor: not-allowed;
        }

        @media (max-width: 600px) {
            .payment-card {
                padding: 20px;
            }

            .payment-detail {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

@include('partials.navbar')

<main class="payment-container">

    <div class="payment-card">

        <h1>
            <i class="fa-solid fa-credit-card"></i>
            Pembayaran TaniMart
        </h1>

        <p class="payment-description">
            Selesaikan pembayaran pesananmu melalui Midtrans.
            Halaman ini digunakan untuk pengujian pembayaran
            menggunakan Midtrans Sandbox.
        </p>

        @if(session('error'))
            <div class="payment-notice error">
                {{ session('error') }}
            </div>
        @endif

        @if(session('success'))
            <div class="payment-notice">
                {{ session('success') }}
            </div>
        @endif

        <div class="payment-detail">
            <span>Nomor Pesanan</span>
            <strong>{{ $order->order_number }}</strong>
        </div>

        <div class="payment-detail">
            <span>Nama Penerima</span>
            <strong>{{ $order->customer_name }}</strong>
        </div>

        <div class="payment-detail">
            <span>Metode Pembayaran</span>
            <strong>{{ $order->payment_method }}</strong>
        </div>

        <div class="payment-detail">
            <span>Status Pesanan</span>
            <strong>{{ $order->status }}</strong>
        </div>

        <div class="payment-detail payment-total">
            <span>Total Pembayaran</span>

            <strong>
                Rp{{ number_format(
                    $order->total,
                    0,
                    ',',
                    '.'
                ) }}
            </strong>
        </div>

        @if(in_array($order->status, ['belum_bayar', 'pending'], true))

            @if($payment && $payment->snap_token)

                <button
                    type="button"
                    id="payButton"
                    class="payment-btn"
                >
                    <i class="fa-solid fa-wallet"></i>
                    Bayar Sekarang
                </button>

            @else

                <form
                    action="{{ route('midtrans.prepare', $order) }}"
                    method="POST"
                    data-payment-form="Menyiapkan pembayaran..."
                >
                    @csrf

                    <button
                        type="submit"
                        class="payment-btn"
                    >
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Siapkan Pembayaran Midtrans</span>
                    </button>
                </form>

            @endif

            <form
                id="checkPaymentForm"
                action="{{ route('midtrans.check', $order) }}"
                method="POST"
                data-payment-form="Memeriksa status..."
            >
                @csrf

                <button
                    type="submit"
                    class="payment-btn secondary"
                >
                    <i class="fa-solid fa-rotate"></i>
                    <span>Periksa Status Pembayaran</span>
                </button>
            </form>

        @else

            <div class="payment-notice">
                Pesanan ini tidak sedang menunggu pembayaran.
                Silakan lihat status terbarunya pada
                halaman Pesanan Saya.
            </div>

        @endif

        <a
            href="{{ route('pesanan.saya') }}"
            class="payment-btn secondary"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke Pesanan Saya
        </a>

    </div>

</main>

@include('partials.footer')

@if(
    filter_var(
        config('midtrans.is_production', false),
        FILTER_VALIDATE_BOOLEAN
    )
)

    <script
        src="https://app.midtrans.com/snap/snap.js"
        data-client-key="{{ config('midtrans.client_key') }}"
    ></script>

@else

    <script
        src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="{{ config('midtrans.client_key') }}"
    ></script>

@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-payment-form]').forEach(function (form) {
        const button = form.querySelector('button[type="submit"]');
        const label = button.querySelector('span');
        const initialLabel = label.textContent;

        form.addEventListener('submit', function (event) {
            if (button.disabled) {
                event.preventDefault();
                return;
            }

            button.disabled = true;
            label.textContent = form.dataset.paymentForm;
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                button.disabled = false;
                label.textContent = initialLabel;
            }
        });
    });

    @if($payment && $payment->snap_token)
    const payButton =
        document.getElementById('payButton');

    const checkForm =
        document.getElementById('checkPaymentForm');

    if (!payButton || !checkForm) {
        return;
    }

    payButton.addEventListener('click', function () {

        if (!window.snap) {
            alert(
                'Midtrans gagal dimuat. ' +
                'Periksa koneksi internet lalu refresh halaman.'
            );
            return;
        }

        window.snap.pay(
            @json($payment->snap_token),
            {
                onSuccess: function () {
                    // Status harus diverifikasi oleh server.
                    checkForm.requestSubmit();
                },

                onPending: function () {
                    checkForm.requestSubmit();
                },

                onError: function () {
                    alert(
                        'Pembayaran belum berhasil. ' +
                        'Silakan periksa status transaksi.'
                    );
                },

                onClose: function () {
                    // Menutup popup bukan bukti pembayaran gagal.
                }
            }
        );

    });
    @endif

});
</script>

</body>
</html>
