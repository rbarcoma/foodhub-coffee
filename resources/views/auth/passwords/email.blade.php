@extends('adminlte::auth.auth-page', ['auth_type' => 'login'])

@section('auth_body')
<form method="POST" action="{{ route('otp.send') }}">
    @csrf

    <div class="input-group mb-3">

        <p class="text-muted text-center mb-3">
            Enter your registered email address and we will send you a 4-digit OTP code to reset your password.
        </p>
        <input type="email" name="email" class="form-control" placeholder="Email" required>
        <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-envelope"></span></div>
        </div>
        
    </div>
    @error('email')
        <p class="text-danger text-center mt-1">{{ $message }}</p>
    @enderror
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <button class="btn btn-primary btn-block">Send OTP</button>

    <div class="text-center mt-3">
        <a href="{{ url('/login') }}" class="text-secondary">← Back to Login</a>
    </div>
</form>


<script>
    const form = document.querySelector("form");
    const button = document.querySelector("button");

    form.addEventListener("submit", () => {
        button.disabled = true;
        button.innerHTML = "Sending...";
    });
</script>

@endsection
