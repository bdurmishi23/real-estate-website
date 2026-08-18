<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\UserModel;
use App\Support\Upload;

$user_id = Auth::requireLogin();
$users = new UserModel($conn);

//current user data
$user = $users->findById($user_id);

if (!$user) {
    die("User not found.");
}

//form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $first_name = $_POST['first_name'] ?? $user['first_name'];
    $last_name = $_POST['last_name'] ?? $user['last_name'];
    $email = $_POST['email'] ?? $user['email'];
    $phone = $_POST['phone'] ?? $user['phone'];
    $bio = $_POST['bio'] ?? $user['bio'];
    $username = $_POST['username'] ?? $user['username'];

    //file upload (validated: extension/MIME whitelist, random filename)
    $profile_pic = $user['profile_pic'];
    try {
        $uploadedFilename = Upload::storeImage($_FILES['profile_pic'] ?? [], __DIR__ . '/uploads/profile_pics');
        if ($uploadedFilename !== null) {
            $profile_pic = 'uploads/profile_pics/' . $uploadedFilename;
            // Delete old profile pic if it exists and isn't the default
            if ($user['profile_pic'] && !str_contains($user['profile_pic'], 'default-profile.jpg')) {
                @unlink(__DIR__ . '/' . $user['profile_pic']);
            }
        }
    } catch (\RuntimeException $e) {
        $error_message = "Error updating profile: " . $e->getMessage();
    }

    if (empty($error_message)) {
        //update database
        try {
            $updated = $users->updateProfile($user_id, [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone' => $phone,
                'bio' => $bio,
                'username' => $username,
                'profile_pic' => $profile_pic,
            ]);
        } catch (\mysqli_sql_exception $e) {
            $updated = false;
            $error_message = "Error updating profile: that username or email is already taken.";
        }

        if ($updated) {
            $_SESSION['success_message'] = "Profile updated successfully!";

            //redirect based on that users  role
            if ($user['role'] === 'seller') {
                header("Location: userpage.php");
            } else {
                header("Location: buyerpage.php");
            }
            exit;
        } elseif (empty($error_message)) {
            $error_message = "Error updating profile.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty - Edit Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --black: #000000;
            --dark-black: #111111;
            --gold: #C4B17D;
            --light-gold: #887652;
            --white: #FFFFFF;
            --gray: #666666;
            --light-gray: #888888;
            --dark-overlay: rgba(0, 0, 0, 0.5);
            --section-bg: #FAFAFA;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
        }

        body {
            background-color: var(--section-bg);
            color: var(--black);
            line-height: 1.6;
        }

        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            background-color: var(--dark-black);
            box-shadow: var(--box-shadow);
            z-index: 100;
            padding: 15px 0;
        }

        .header-container {
            width: 100%;
            max-width: 1800px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo i {
            font-size: 28px;
            color: var(--gold);
        }

        .user-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            padding-top: 100px;
            display: flex;
            justify-content: center;
        }

        .edit-profile-container {
            width: 100%;
            max-width: 800px;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            margin-bottom: 40px;
        }

        .edit-profile-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .edit-profile-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark-black);
            margin-bottom: 8px;
        }

        .edit-profile-subtitle {
            color: var(--gray);
            font-size: 16px;
        }

        .profile-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group.profile-pic {
            display: flex;
            flex-direction: column;
            align-items: center;
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-black);
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
            background-color: var(--white);
            color: var(--black);
        }

        .form-control:focus {
            border-color: var(--gold);
            outline: none;
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.2);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .profile-pic-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 12px;
            border: 4px solid var(--gold);
            border-radius: 50%;
            overflow: hidden;
        }

        .profile-pic {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .profile-pic-upload {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 40px;
            height: 40px;
            background: var(--gold);
            border: 3px solid var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }

        .profile-pic-upload input {
            display: none;
        }
        .profile-pic-upload i {
            color: #fff;
            font-size: 1rem;
        }
        .form-actions {
            grid-column: span 2;
            display: flex;
            justify-content: flex-end;
            gap: 16px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold), var(--light-gold));
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            box-shadow: 0 6px 12px rgba(196, 177, 125, 0.4);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--gold);
            color: var(--gold);
        }

        .btn-outline:hover {
            background-color: var(--gold);
            color: white;
        }

        .alert {
            padding: 16px;
            border-radius: var(--border-radius);
            margin-bottom: 24px;
            grid-column: span 2;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }


        @media (max-width: 768px) {
            .profile-form {
                grid-template-columns: 1fr;
            }

            .form-group.full-width,
            .form-group.profile-pic,
            .form-actions {
                grid-column: span 1;
            }

            .edit-profile-container {
                padding: 24px;
            }

            .header-container {
                padding: 0 20px;
            }
        }
    </style>
</head>
<body>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-home"></i>
            <span>BELVOIR REALTY</span>
        </a>
        <div class="user-actions">
            <a href="profile.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Profile
            </a>
            <img src="<?= htmlspecialchars($user['profile_pic'] ?? 'assets/images/default-profile.jpg') ?>" alt="User" class="user-avatar">
        </div>
    </div>
</header>

<div class="container">
    <div class="edit-profile-container">
        <div class="edit-profile-header">
            <h1 class="edit-profile-title">Edit Your Profile</h1>
            <p class="edit-profile-subtitle">Update your personal information and profile picture</p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['success_message'] ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?= $error_message ?>
            </div>
        <?php endif; ?>

        <form class="profile-form" method="POST" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <div class="form-group profile-pic">
                <div class="profile-pic-container">
                    <img
                        src="<?= htmlspecialchars($user['profile_pic'] ?? 'assets/images/default-profile.jpg') ?>"
                        alt="Profile Picture"
                        id="profile-pic-preview"
                        class="profile-pic"
                    >
                    <label for="profile-pic-input" class="profile-pic-upload">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input
                        type="file"
                        id="profile-pic-input"
                        name="profile_pic"
                        accept="image/*"
                        style="display:none"
                    >
                </div>
                <small>Click the camera to change</small>
            </div>


            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text"
                       id="first_name"
                       name="first_name"
                       class="form-control"
                       value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text"
                       id="last_name"
                       name="last_name"
                       class="form-control"
                       value="<?= htmlspecialchars($user['last_name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text"
                       id="username"
                       name="username"
                       class="form-control"
                       value="<?= htmlspecialchars($user['username'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       value="<?= htmlspecialchars($user['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel"
                       id="phone"
                       name="phone"
                       class="form-control"
                       value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>

            <div class="form-group full-width">
                <label for="bio">Bio</label>
                <textarea id="bio"
                          name="bio"
                          class="form-control"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <a href="<?= $user['role'] === 'buyer' ? 'buyerpage.php' : 'userpage.php' ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('profile-pic-input').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('profile-pic-preview').src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
</script>
</body>
</html>