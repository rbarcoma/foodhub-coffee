@extends('adminlte::auth.auth-page', ['auth_type' => 'verification'])

@section('auth_body')

<form id="otpForm" action="{{ route('otp.verify.submit') }}" method="POST">
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">

    <label class="mb-2 text-center d-block">Enter OTP Code</label>

    <p class="text-center text-muted mb-3">
        OTP sent to your email: <strong>{{ $email }}</strong>
    </p>

    <div class="d-flex justify-content-center gap-2 mb-3" style="gap: 10px;">
        <input type="text" maxlength="1" class="otp-input form-control text-center" />
        <input type="text" maxlength="1" class="otp-input form-control text-center" />
        <input type="text" maxlength="1" class="otp-input form-control text-center" />
        <input type="text" maxlength="1" class="otp-input form-control text-center" />
    </div>

    {{-- Hidden final OTP value --}}
    <input type="hidden" name="otp" id="otpFinal">

    @error('otp')
        <span class="text-danger d-block text-center">{{ $message }}</span>
    @enderror

    <button class="btn btn-primary btn-block mt-3" id="verifyBtn" disabled>Verify OTP</button>

    <div class="text-center mt-3">
        <button type="button" id="resendBtn" class="btn btn-link p-0" disabled>
            Resend OTP (<span id="timer">30</span>s)
        </button>

        <div class="text-center mt-2">
            <a href="{{ url('/password/reset') }}" class="text-secondary">
                ← Back to Email
            </a>
        </div>
    </div>
</form>

@endsection

@section('js')
<script>
    const inputs = document.querySelectorAll('.otp-input');
    const otpFinal = document.getElementById('otpFinal');
    const verifyBtn = document.getElementById('verifyBtn');
    const resendBtn = document.getElementById('resendBtn');
    const timerDisplay = document.getElementById('timer');

    // Auto-focus behavior
    inputs.forEach((input, index) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/[^0-9]/g, '');

            if (input.value !== '' && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }

            updateFinalOtp();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && input.value === '' && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });

    // Combine digits into hidden field
    function updateFinalOtp() {
        let otp = '';
        inputs.forEach(i => otp += i.value);
        otpFinal.value = otp;

        verifyBtn.disabled = otp.length !== 4;

        if (otp.length === 4) {
            document.getElementById('otpForm').submit();
        }
    }

    // TIMER FUNCTION
    let timeLeft = 30;
    let timer = setInterval(() => {
        timeLeft--;
        timerDisplay.innerText = timeLeft;

        if (timeLeft <= 0) {
            clearInterval(timer);
            resendBtn.disabled = false;
            resendBtn.innerText = "Resend OTP";
        }
    }, 1000);

    // RESEND OTP FUNCTION
    resendBtn.addEventListener('click', () => {
        resendBtn.disabled = true;
        resendBtn.innerText = "Sending...";

        fetch("{{ route('otp.send') }}", {
            method: "POST",
            headers: { 
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}" 
            },
            body: JSON.stringify({ email: "{{ $email }}" })
        })
        .then(() => {
            // Reset timer
            timeLeft = 30;
            timerDisplay.innerText = timeLeft;
            resendBtn.disabled = true;

            timer = setInterval(() => {
                timeLeft--;
                timerDisplay.innerText = timeLeft;

                if (timeLeft <= 0) {
                    clearInterval(timer);
                    resendBtn.disabled = false;
                    resendBtn.innerText = "Resend OTP";
                }
            }, 1000);
        });
    });
</script>
@endsection
