@extends('layouts.app')

@section('content')
<div class="login-container">
    <div class="login-box">
        <h2>Welcome to Chat</h2>
        <p>Login with your email</p>
        
        <div id="email-step">
            <input type="email" id="email" placeholder="Enter your email address" required>
            <button id="send-otp-btn">Send OTP</button>
            <div id="email-error" class="error-text"></div>
        </div>
        
        <div id="otp-step" style="display: none;">
            <p class="info-text">OTP sent to your email</p>
            <input type="text" id="otp" placeholder="Enter 6-digit OTP" required>
            <button id="verify-otp-btn">Verify OTP</button>
            <div id="otp-error" class="error-text"></div>
        </div>
    </div>
</div>
@endsection

@stack('scripts')
<script src="{{ asset('js/auth.js') }}"></script>
