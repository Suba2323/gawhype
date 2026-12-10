
<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Women's Research Portal</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>

<div class="login-container">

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
        <div class="login-card">

            <div class="lock-icon">🔒</div>

            <h2>Login</h2>
            <p class="subtitle">Access your account</p>

            <form action="#" method="POST">

                <div class="input-box">
                    <span>👤</span>
                    <input type="text"
                           name="username"
                           placeholder="Username or Email"
                           required>
                </div>

                <div class="input-box">
                    <span>🔐</span>
                    <input type="password"
                           name="password"
                           placeholder="Password"
                           required>
                </div>

                <div class="options">
                    <label>
                        <input type="checkbox" name="remember">
                        Remember Me
                    </label>

                    <a href="forgot-password.php">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" class="login-btn">
                    Login →
                </button>

            </form>

            <div class="or">
                <span></span> OR <span></span>
            </div>

            <p class="register">
                Don't have an account?
                <a href="register.php">Register here</a>
            </p>

        </div>
    </div>

</div>

<footer>
    <p>© 2026 Women's Research Portal. All Rights Reserved.</p>
    <p>Research Today... A Better Tomorrow... ♡</p>
</footer>

</body>
</html>
