<?php
session_start();
include '../includes/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // input sanitization
    $username = trim(filter_input(INPUT_POST, "username", FILTER_SANITIZE_STRING));
    $email = trim(filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL));
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];
    $first_name = trim(filter_input(INPUT_POST, "first_name", FILTER_SANITIZE_STRING));
    $last_name = trim(filter_input(INPUT_POST, "last_name", FILTER_SANITIZE_STRING));
    $phone = trim(filter_input(INPUT_POST, "phone", FILTER_SANITIZE_STRING));
    $role = $_POST["role"];
    $address = trim(filter_input(INPUT_POST, "address", FILTER_SANITIZE_STRING));
    $city = trim(filter_input(INPUT_POST, "city", FILTER_SANITIZE_STRING));
    $state = trim(filter_input(INPUT_POST, "state", FILTER_SANITIZE_STRING));
    $zip_code = trim(filter_input(INPUT_POST, "zip_code", FILTER_SANITIZE_STRING));

    //do passwords match
    if ($password !== $confirm_password) {
        $_SESSION['error'] = 'Passwords do not match!';
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email format!';
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
//password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    //checkif username/pass already exist
    $check_stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    if (!$check_stmt) {
        $_SESSION['error'] = 'Database error: '.$conn->error;
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['error'] = 'Username or email already exists!';
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    } else {
        //insert new user
        $insert_stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role, address, city, state, zip_code, created_at) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

        if (!$insert_stmt) {
            $_SESSION['error'] = 'Database error: '.$conn->error;
            header("Location: ".$_SERVER['PHP_SELF']);
            exit;
        }

        $insert_stmt->bind_param("sssssssssss", $username, $email, $password_hash, $first_name, $last_name, $phone, $role, $address, $city, $state, $zip_code);

        if ($insert_stmt->execute()) {
            $user_id = $insert_stmt->insert_id;

            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['success'] = 'Account created successfully!';

            //send to userpage
            header("Location: userpage.php");
            exit;
        } else {
            $_SESSION['error'] = 'Error creating account: ' . $insert_stmt->error;
            header("Location: ".$_SERVER['PHP_SELF']);
            exit;
        }
    }
}

//display if they exist
$error_message = isset($_SESSION['error']) ? $_SESSION['error'] : '';
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Belvoir Realty</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        .gold-text {
            color: #C4B17D;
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
            overflow-y: auto;
        }

        .form-container {
            width: 100%;
            max-width: 550px;
        }

        .form-container h3 {
            text-align: center;
            margin-bottom: 2.5rem;
            color: #000;
            font-weight: 600;
            font-size: 1.8rem;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 1rem;
        }

        .form-group {
            position: relative;
            flex: 1;
            margin-bottom: 1.5rem;
        }

        .form-group i {
            position: absolute;
            left: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
            font-size: 1.2rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1.1rem 1.5rem 1.1rem 4rem;
            border: 1px solid #ddd;
            border-radius: 30px;
            background: #f9f9f9;
            outline: none;
            color: #333;
            transition: all 0.3s;
            font-size: 1.1rem;
        }
        .form-group select {
            appearance: none;
            padding-right: 2.5rem;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1.5rem center;
            background-size: 1.2rem;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: #c4b17d;
            box-shadow: 0 0 0 2px rgba(255, 215, 0, 0.2);
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #000, #333);
            border: none;
            color: white;
            padding: 1.1rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1.5rem;
            font-size: 1.1rem;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #333, #000);
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .login-link {
            text-align: center;
            margin-top: 2.5rem;
            color: #666;
            font-size: 1.05rem;
        }

        .login-link a {
            color: #000;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .login-link a:hover {
            color: gold;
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

            .form-row {
                display: flex;
                gap: 25px;
                margin-bottom: 1.5rem;
            }
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            text-align: center;
        }

        .alert-error {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }

        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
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
        <h1 class="gold-text">Join Belvoir Realty Today</h1>
        <p class="gold-text">Step inside — your future home or sale awaits.</p>
        <div class="decorative-shape" style="top: 20%; left: 10%;"></div>
        <div class="decorative-shape" style="top: 50%; left: 15%; width: 30px;"></div>
        <div class="decorative-shape" style="top: 70%; left: 20%; width: 40px;"></div>
    </div>

    <div class="right-panel">
        <div class="form-container">
            <h3>Create Account</h3>


            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <form id="signupForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" placeholder="Username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="first_name" placeholder="First Name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="last_name" placeholder="Last Name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="tel" name="phone" placeholder="Phone Number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>

                <div class="form-group">
                    <i class="fas fa-user-tag"></i>
                    <select name="role" required>
                        <option value="" disabled selected>Select Role</option>
                        <option value="buyer" <?php echo (isset($_POST['role']) && $_POST['role'] == 'buyer') ? 'selected' : ''; ?>>Buyer</option>
                        <option value="seller" <?php echo (isset($_POST['role']) && $_POST['role'] == 'seller') ? 'selected' : ''; ?>>Seller</option>
                    </select>
                </div>

                <div class="form-group">
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" name="address" placeholder="Street Address" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-city"></i>
                        <input type="text" name="city" placeholder="City" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <i class="fas fa-map-pin"></i>
                        <input type="text" name="state" placeholder="State" value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <i class="fas fa-mail-bulk"></i>
                    <input type="text" name="zip_code" placeholder="ZIP Code" value="<?php echo isset($_POST['zip_code']) ? htmlspecialchars($_POST['zip_code']) : ''; ?>">
                </div>

                <button type="submit" class="btn-submit">Create Account</button>
            </form>

            <div class="login-link">
                <p>Already have an account? <a href="login.php">Log In</a></p>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('signupForm').addEventListener('submit', function(e) {
        const password = document.querySelector('input[name="password"]').value;
        const confirmPassword = document.querySelector('input[name="confirm_password"]').value;

        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }

        return true;
    });
</script>

</body>
</html>