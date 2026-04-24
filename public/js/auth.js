document.addEventListener('DOMContentLoaded', () => {
    const emailStep = document.getElementById('email-step');
    const otpStep = document.getElementById('otp-step');
    const sendOtpBtn = document.getElementById('send-otp-btn');
    const verifyOtpBtn = document.getElementById('verify-otp-btn');
    const emailInput = document.getElementById('email');
    const otpInput = document.getElementById('otp');
    const emailError = document.getElementById('email-error');
    const otpError = document.getElementById('otp-error');
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    sendOtpBtn.addEventListener('click', async () => {
        const email = emailInput.value.trim();
        if (!email) {
            emailError.textContent = 'Email is required';
            return;
        }
        
        emailError.textContent = '';
        sendOtpBtn.disabled = true;
        sendOtpBtn.textContent = 'Sending...';

        try {
            const response = await fetch('/login/send-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ email })
            });
            const data = await response.json();

            if (response.ok && data.success) {
                emailStep.style.display = 'none';
                otpStep.style.display = 'block';
            } else {
                emailError.textContent = data.message || 'Error sending OTP';
            }
        } catch (error) {
            emailError.textContent = 'Network error occurred';
        } finally {
            sendOtpBtn.disabled = false;
            sendOtpBtn.textContent = 'Send OTP';
        }
    });

    verifyOtpBtn.addEventListener('click', async () => {
        const email = emailInput.value.trim();
        const otp = otpInput.value.trim();
        
        if (!otp) {
            otpError.textContent = 'OTP is required';
            return;
        }
        
        otpError.textContent = '';
        verifyOtpBtn.disabled = true;
        verifyOtpBtn.textContent = 'Verifying...';

        try {
            const response = await fetch('/login/verify-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ email, otp })
            });
            const data = await response.json();

            if (response.ok && data.success) {
                window.location.href = data.redirect;
            } else {
                otpError.textContent = data.message || 'Invalid OTP';
            }
        } catch (error) {
            otpError.textContent = 'Network error occurred';
        } finally {
            verifyOtpBtn.disabled = false;
            verifyOtpBtn.textContent = 'Verify OTP';
        }
    });
});
