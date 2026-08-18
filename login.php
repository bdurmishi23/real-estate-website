<?php
session_start();
include __DIR__ . '/includes/db.php';

use App\Csrf;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::requireValid();

    $username = $_POST["username"];
    $password = $_POST["password"];

    //if user exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            //redirect based on role
            if ($user['role'] === 'buyer') {
                header("Location: buyerpage.php");
            } elseif ($user['role'] === 'seller') {
                header("Location: userpage.php");
            } else {
                //if role is missing
                header("Location: index.php");
            }
            exit();
        } else {
            $error_message = 'Invalid password';
        }
    } else {
        $error_message = 'Username not found';
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Landing Page</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body, html {
            height: 100%;
            width: 100%;
        }

        .main-container {
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        .left-panel {
            flex: 1;
            background: linear-gradient(135deg, #000000, #222222);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 3rem;
            color: white;
            position: relative;
        }

        .left-panel h1 {
            font-size: clamp(2rem, 5vw, 3.5rem);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .left-panel p {
            font-size: 1.1rem;
            color: #b0b0b0;
            max-width: 500px;
        }
        .gold-text {
            color: #C4B17D;
        }
        .decorative-shape {
            position: absolute;
            width: 50px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            transform: skew(-30deg);
            border-radius: 5px;
        }

        .right-panel {
            flex: 1;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
        }

        .form-container {
            width: 100%;
            max-width: 500px;
        }

        .form-container h3 {
            text-align: center;
            margin-bottom: 2.5rem;
            color: #000;
            font-weight: 600;
            font-size: 1.5rem;
        }

        .form-group {
            position: relative;
            margin-bottom: 2rem;
        }

        .form-group i {
            position: absolute;
            left: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
            font-size: 1.2rem;
        }

        .form-group input {
            width: 100%;
            padding: 1rem 1.5rem 1rem 4rem;
            border: 1px solid #ddd;
            border-radius: 30px;
            background: #f9f9f9;
            outline: none;
            color: #333;
            transition: all 0.3s;
            font-size: 1.1rem;
        }

        .form-group input:focus {
            border-color: #d8c499;
            box-shadow: 0 0 0 2px rgba(255, 215, 0, 0.2);
        }

        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            color: #666;
        }

        .options a {
            color: #666;
            text-decoration: none;
            transition: color 0.3s;
        }

        .options a:hover {
            color: #000;
        }

        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #000, #333);
            border: none;
            color: white;
            padding: 1rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1.1rem;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #333, #000);
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .create-account {
            text-align: center;
            margin-top: 2rem;
            color: #666;
        }

        .create-account a {
            display: inline-block;
            background: #f9f9f9;
            border: 1px solid #ddd;
            color: #333;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            margin-top: 0.5rem;
            transition: all 0.3s;
        }

        .create-account a:hover {
            background: #eee;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
        }

        .error-message {
            color: #ff0000;
            text-align: center;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }

            .left-panel, .right-panel {
                flex: none;
                width: 100%;
                height: auto;
                padding: 2rem;
            }

            .left-panel {
                align-items: center;
                text-align: center;
                padding-bottom: 1.5rem;
            }

            .right-panel {
                padding-top: 1.5rem;
            }
        }

        .belvoir-logo {
            position: absolute;
            top: 30px;
            left: 30px;
            z-index: 10;
            color: #C4B17D !important;
            font-size: 1.2rem;
            text-decoration: none;
            cursor: pointer;
            display: flex;
            align-items: center;
        }

        .belvoir-logo i {
            font-size: 1.5rem;
        }


        @media (max-width: 768px) {
            .belvoir-logo {
                position: static;
                text-align: center;
                margin-bottom: 2rem;
                padding-top: 20px;
                width: 100%;
                justify-content: center;
            }
        }
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    </style>
</head>
<body>

<div class="main-container">
    <div class="left-panel">
        <a href="index.php" class="belvoir-logo" title="Home">
            <i class="fas fa-home"></i>
        </a>
        <h1 class="gold-text">Welcome back to Belvoir Realty</h1>
        <p class="gold-text">Log in and make your next move.</p>
        <div class="decorative-shape" style="top: 20%; left: 10%;"></div>
        <div class="decorative-shape" style="top: 50%; left: 15%; width: 30px;"></div>
        <div class="decorative-shape" style="top: 70%; left: 20%; width: 40px;"></div>
    </div>

    <div class="right-panel">
        <div class="form-container">
            <h3 class="gold-text">User Login</h3>

            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <?= Csrf::field() ?>
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="passwordInput" name="password" placeholder="Password" required>
                </div>
                <div class="options">
                    <label>
                        <input type="checkbox" id="showPasswordCheckbox" style="accent-color: #000;">
                        Show Password
                    </label>
                    <a href="#">Forgot password?</a>
                </div>
                <button type="submit" class="btn-login">Login</button>
            </form>

            <div class="create-account">
                <p>Don't have an account?</p>
                <a href="signup.php">Create an Account</a>
            </div>
        </div>
    </div>
</div>
<script>
    const checkbox = document.getElementById('showPasswordCheckbox');
    const passwordInput = document.getElementById('passwordInput');

    checkbox.addEventListener('change', function () {
        passwordInput.type = this.checked ? 'text' : 'password';
    });
</script>

</body>
</html>