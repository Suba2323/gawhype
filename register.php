
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Women's Research Portal</title>
    <link rel="stylesheet" href="css/register.css">
</head>
<body>

<div class="register-container">

    <div class="left-section">
        <div class="brand">
            <div class="logo">📚</div>
            <div>
                <h1>Women's<br>Research Portal</h1>
                <p>Explore • Learn • Grow</p>
            </div>
        </div>

        <div class="tagline">
            <h2>Empowering Women</h2>
            <h2>Through Knowledge & Research</h2>
        </div>

        <div class="books">
            <div class="book">📖 Research</div>
            <div class="book">📚 Education</div>
            <div class="book">🌸 Innovation</div>
            <div class="book">🎓 Women Empowerment</div>
        </div>
    </div>

    <div class="right-section">

        <!-- REGISTER FORM -->
        <div class="register-card" id="registerCard">

            <div class="icon">👤</div>
            <h2>Register</h2>
            <p class="subtitle">Create your account</p>

            <form id="registerForm">

                <div class="input-box">
                    <span>👤</span>
                    <input type="text" id="fullname"
                           placeholder="Full Name" required>
                </div>

                <div class="input-box">
                    <span>✉️</span>
                    <input type="email" id="email"
                           placeholder="Email Address" required>
                </div>

                <div class="input-box">
                    <span>🔒</span>
                    <input type="password" id="password"
                           placeholder="Password" required>
                </div>

                <div class="input-box">
                    <span>🔒</span>
                    <input type="password" id="confirmPassword"
                           placeholder="Confirm Password" required>
                </div>

                <button type="submit" class="register-btn">
                    Send OTP →
                </button>

            </form>

            <div class="or">
                <span></span> OR <span></span>
            </div>

            <p class="login-link">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>
        </div>

        <!-- OTP VERIFICATION -->
        <div class="register-card otp-card"
             id="otpCard" style="display:none;">

            <div class="icon">✉️</div>
            <h2>OTP Verification</h2>
            <p class="subtitle">
                Enter the OTP sent to your email
            </p>

            <p class="email-message" id="emailMessage"></p>

            <form id="otpForm">
                <div class="input-box otp-input">
                    <input type="text"
                           id="otp"
                           placeholder="Enter 6-digit OTP"
                           maxlength="6"
                           inputmode="numeric"
                           pattern="[0-9]{6}"
                           required>
                </div>

                <button type="submit" class="register-btn">
                    Verify OTP ✓
                </button>
            </form>

            <button type="button" class="resend-btn"
                    id="resendBtn">
                Resend OTP
            </button>

            <button type="button" class="back-btn"
                    id="backBtn">
                ← Back to Register
            </button>
        </div>

    </div>
</div>

<footer>
    <p>© 2026 Women's Research Portal. All Rights Reserved.</p>
    <p>Research Today... A Better Tomorrow... ♡</p>
</footer>


<script>
const registerForm = document.getElementById('registerForm');
const otpForm = document.getElementById('otpForm');

registerForm.addEventListener('submit', async function(e) {
    e.preventDefault();

    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (password !== confirmPassword) {
        alert('Passwords do not match!');
        return;
    }

    const formData = new FormData();
    formData.append('fullname', document.getElementById('fullname').value);
    formData.append('email', document.getElementById('email').value);
    formData.append('password', password);

    const button = registerForm.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = 'Sending OTP...';

    try {
        const response = await fetch('send_otp.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            document.getElementById('emailMessage').textContent =
                'OTP sent to: ' + document.getElementById('email').value;

            document.getElementById('registerCard').style.display = 'none';
            document.getElementById('otpCard').style.display = 'block';
        } else {
            alert(result.message);
        }

    } catch (error) {
        alert('Error sending OTP. Check your PHP files.');
    } finally {
        button.disabled = false;
        button.textContent = 'Send OTP →';
    }
});

otpForm.addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData();
    formData.append('otp', document.getElementById('otp').value);

    try {
        const response = await fetch('verify_otp.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            const completeResponse = await fetch('complete_register.php', {
                method: 'POST'
            });

            const completeResult = await completeResponse.json();

            if (completeResult.success) {
                alert('Registration successful!');
                window.location.href = 'login.php';
            } else {
                alert(completeResult.message);
            }
        } else {
            alert(result.message);
        }

    } catch (error) {
        alert('OTP verification error. Please try again.');
    }
});

document.getElementById('backBtn').addEventListener('click', function() {
    document.getElementById('otpCard').style.display = 'none';
    document.getElementById('registerCard').style.display = 'block';
});

document.getElementById('resendBtn').addEventListener('click', function() {
    alert('Please register again to request a new OTP.');
});
</script>


</body>
</html>
