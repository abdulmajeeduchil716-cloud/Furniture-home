<?php
session_start();
require_once 'config.php';

// Initialize variables
$show_security_form = false;
$show_reset_form = false;
$error = null;
$success = null;

// Rate limiting for forgot password attempts
if (!isset($_SESSION['reset_attempts'])) {
    $_SESSION['reset_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

// Reset attempt counter after 1 hour
if (time() - $_SESSION['last_attempt_time'] > 3600) {
    $_SESSION['reset_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'login':
                $email = $_POST['email'];
                $password = $_POST['password'];
                $remember = isset($_POST['remember']) ? true : false;

                try {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();

                    // Debug information
                    error_log("Login attempt for email: " . $email);
                    if ($user) {
                        error_log("User found in database");
                        error_log("Stored password hash: " . $user['password']);
                        error_log("Password verify result: " . (password_verify($password, $user['password']) ? "true" : "false"));
                    } else {
                        error_log("No user found with this email");
                    }

                    if ($user && password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        
                        if ($remember) {
                            // Store only the email in the remember token, we'll verify password on login
                            setcookie('remember_token', base64_encode($email), time() + (30 * 24 * 60 * 60), '/');
                        }
                        
                        if ($user['role'] === 'admin') {
                            header('Location: admin/dashboard.php');
                        } else {
                            header('Location: Home/home.html');
                        }
                        exit();
                    } else {
                        $error = "Invalid email or password";
                    }
                } catch(PDOException $e) {
                    $error = "Error: " . $e->getMessage();
                }
                break;

            case 'signup':
                $username = $_POST['new_username'];
                $email = $_POST['new_email'];
                $password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                $security_question_1 = $_POST['security_question_1'];
                $security_answer_1 = $_POST['security_answer_1'];
                $security_question_2 = $_POST['security_question_2'];
                $security_answer_2 = $_POST['security_answer_2'];

                if ($password !== $confirm_password) {
                    $error = "Passwords do not match";
                } else {
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                        $stmt->execute([$email]);
                        if ($stmt->fetchColumn() > 0) {
                            $error = "Email already exists";
                        } else {
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            // Debug signup process
                            error_log("Signup attempt for email: " . $email);
                            error_log("Generated password hash: " . $hashed_password);
                            
                            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, security_question_1, security_answer_1, security_question_2, security_answer_2) VALUES (?, ?, ?, 'user', ?, ?, ?, ?)");
                            if ($stmt->execute([$username, $email, $hashed_password, $security_question_1, strtolower($security_answer_1), $security_question_2, strtolower($security_answer_2)])) {
                                $_SESSION['user_id'] = $pdo->lastInsertId();
                                header('Location: Home/home.html');
                                exit();
                            } else {
                                $error = "Error creating account";
                            }
                        }
                    } catch(PDOException $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
                break;

            case 'forgot_password':
                $email = $_POST['forgot_email'];
                
                // Check rate limiting
                if ($_SESSION['reset_attempts'] >= 5) {
                    $time_left = 3600 - (time() - $_SESSION['last_attempt_time']);
                    $error = "Too many attempts. Please try again in " . ceil($time_left / 60) . " minutes.";
                    break;
                }
                
                // First step: Just entered email
                if (!isset($_POST['security_answer_1'])) {
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                        $stmt->execute([$email]);
                        $user = $stmt->fetch();
                        
                        if ($user) {
                            $_SESSION['temp_email'] = $email;
                            $_SESSION['temp_user_id'] = $user['id'];
                            $_SESSION['security_question_1'] = $user['security_question_1'];
                            $_SESSION['security_question_2'] = $user['security_question_2'];
                            $show_security_form = true;
                            
                            // Store notification in session instead of sending email
                            $_SESSION['reset_notification'] = "Password reset initiated for account: " . $email;
                        } else {
                            $_SESSION['reset_attempts']++;
                            $_SESSION['last_attempt_time'] = time();
                            $error = "No account found with this email address";
                        }
                    } catch(PDOException $e) {
                        error_log($e->getMessage());
                        $error = "Error processing request. Please try again.";
                    }
                } 
                // Second step: Entered security answers
                else {
                    $email = $_SESSION['temp_email'];
                    $answer1 = strtolower(trim($_POST['security_answer_1']));
                    $answer2 = strtolower(trim($_POST['security_answer_2']));
                    
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                        $stmt->execute([$email]);
                        $user = $stmt->fetch();
                        
                        if ($user) {
                            if ($answer1 === strtolower(trim($user['security_answer_1'])) && 
                                $answer2 === strtolower(trim($user['security_answer_2']))) {
                                
                                // If answers match, show password reset form
                                $_SESSION['reset_user_id'] = $user['id'];
                                $show_reset_form = true;
                                unset($_SESSION['temp_email']);
                                unset($_SESSION['security_question_1']);
                                unset($_SESSION['security_question_2']);
                                
                                // Reset attempt counter on successful verification
                                $_SESSION['reset_attempts'] = 0;
                                
                            } else {
                                $_SESSION['reset_attempts']++;
                                $_SESSION['last_attempt_time'] = time();
                                $error = "Incorrect security answers. " . (5 - $_SESSION['reset_attempts']) . " attempts remaining.";
                                $show_security_form = true;
                            }
                        } else {
                            $error = "Invalid request. Please try again.";
                            unset($_SESSION['temp_email']);
                            unset($_SESSION['security_question_1']);
                            unset($_SESSION['security_question_2']);
                        }
                    } catch(PDOException $e) {
                        error_log($e->getMessage());
                        $error = "Error processing request. Please try again.";
                    }
                }
                break;

            case 'reset_password':
                if (isset($_SESSION['reset_user_id'])) {
                    $new_password = $_POST['new_password'];
                    $confirm_password = $_POST['confirm_password'];
                    
                    // Password validation
                    if (strlen($new_password) < 8) {
                        $error = "Password must be at least 8 characters long";
                        $show_reset_form = true;
                    } else if ($new_password !== $confirm_password) {
                        $error = "Passwords do not match";
                        $show_reset_form = true;
                    } else {
                        try {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                            if ($stmt->execute([$hashed_password, $_SESSION['reset_user_id']])) {
                                $success = "Password updated successfully! Please login with your new password.";
                                // Store success message in session for display after redirect
                                $_SESSION['success_message'] = "Password has been reset successfully. You can now login with your new password.";
                                unset($_SESSION['reset_user_id']);
                                $_SESSION['reset_attempts'] = 0;
                                header('Location: login.php');
                                exit();
                            } else {
                                $error = "Error updating password";
                                $show_reset_form = true;
                            }
                        } catch(PDOException $e) {
                            error_log($e->getMessage());
                            $error = "Error updating password";
                            $show_reset_form = true;
                        }
                    }
                }
                break;
        }
    }
}

// Check for remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $remembered_email = base64_decode($_COOKIE['remember_token']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$remembered_email]);
    $user = $stmt->fetch();
    if ($user) {
        // Don't auto-login, but pre-fill the email field
        $_SESSION['remembered_email'] = $remembered_email;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furniture Home - Login</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(rgba(255, 255, 255, 0.8), rgba(255, 255, 255, 0.8)),
                        url('https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        .logo { text-align: center; margin-bottom: 2rem; color: #2d6a4f; }
        .logo h1 { font-size: 2.5rem; margin-bottom: 0.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        label { display: block; margin-bottom: 0.5rem; color: #2d6a4f; }
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #DEB887;
            border-radius: 8px;
            font-size: 1rem;
        }
        .btn {
            background-color:rgb(8, 129, 90);
            color: white;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            width: 100%;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 1rem;
        }
        .error {
            background-color: #fde2e2;
            color: #e02424;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .success {
            background-color: #def7ec;
            color: #03543f;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .form-container {
            display: none;
        }
        .form-container.active {
            display: block;
        }
        .links {
            text-align: center;
            margin-top: 1rem;
        }
        .links a {
            color: #8B4513;
            text-decoration: none;
            margin: 0 0.5rem;
        }
        .remember-me {
            display: flex;
            align-items: center;
            margin: 1rem 0;
        }
        .remember-me input {
            width: auto;
            margin-right: 0.5rem;
        }
        .question {
            background-color: #f3f4f6;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            color: #374151;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }

        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }

        .alert-info {
            color: #0c5460;
            background-color: #d1ecf1;
            border-color: #bee5eb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🪑Furniture Home🏠</h1>
            <p>Quality furniture for your dream home</p>
        </div>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['reset_notification'])): ?>
            <div class="alert alert-info">
                <?php 
                echo htmlspecialchars($_SESSION['reset_notification']);
                unset($_SESSION['reset_notification']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" class="form-container active" method="POST">
            <h2>Welcome to FurnitureHome</h2>
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email" value="<?php echo isset($_SESSION['remembered_email']) ? htmlspecialchars($_SESSION['remembered_email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>
            <div class="remember-me">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me</label>
            </div>
            <button type="submit" class="btn">Sign In</button>
            <div class="links">
                <a href="#" onclick="showForm('signupForm'); return false;">Create Account</a>
                <a href="#" onclick="showForm('forgotForm'); return false;">Forgot Password?</a>
            </div>
        </form>

        <!-- Signup Form -->
        <form id="signupForm" class="form-container" method="POST">
            <input type="hidden" name="action" value="signup">
            <div class="form-group">
                <label for="new_username">Username</label>
                <input type="text" id="new_username" name="new_username" required placeholder="Choose a username">
            </div>
            <div class="form-group">
                <label for="new_email">Email</label>
                <input type="email" id="new_email" name="new_email" required placeholder="Enter your email">
            </div>
            <div class="form-group">
                <label for="new_password">Password</label>
                <input type="password" id="new_password" name="new_password" required placeholder="Choose a password">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm your password">
            </div>
            <div class="form-group">
                <label for="security_question_1">Security Question 1</label>
                <select name="security_question_1" id="security_question_1" required>
                    <?php foreach ($security_questions as $question): ?>
                        <option value="<?php echo htmlspecialchars($question); ?>"><?php echo htmlspecialchars($question); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="security_answer_1">Answer 1</label>
                <input type="text" id="security_answer_1" name="security_answer_1" required placeholder="Enter your answer">
            </div>
            <div class="form-group">
                <label for="security_question_2">Security Question 2</label>
                <select name="security_question_2" id="security_question_2" required>
                    <?php foreach ($security_questions as $question): ?>
                        <option value="<?php echo htmlspecialchars($question); ?>"><?php echo htmlspecialchars($question); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="security_answer_2">Answer 2</label>
                <input type="text" id="security_answer_2" name="security_answer_2" required placeholder="Enter your answer">
            </div>
            <button type="submit" class="btn">Create Account</button>
            <div class="links">
                <a href="#" onclick="showForm('loginForm'); return false;">Back to Login</a>
            </div>
        </form>

        <!-- Forgot Password Form -->
        <form id="forgotForm" class="form-container <?php echo ($show_security_form || $show_reset_form) ? 'active' : ''; ?>" method="POST">
            <?php if (!$show_security_form && !$show_reset_form): ?>
                <input type="hidden" name="action" value="forgot_password">
                <h2>Reset Furniture Home Password</h2>
                <div class="form-group">
                    <label for="forgot_email">Email</label>
                    <input type="email" id="forgot_email" name="forgot_email" required placeholder="Enter your registered email">
                </div>
                <button type="submit" class="btn">Continue</button>
            <?php endif; ?>
            
            <?php if ($show_security_form): ?>
                <input type="hidden" name="action" value="forgot_password">
                <input type="hidden" name="forgot_email" value="<?php echo htmlspecialchars($_SESSION['temp_email']); ?>">
                <h2>Furniture Home Security</h2>
                <div class="question"><?php echo htmlspecialchars($_SESSION['security_question_1']); ?></div>
                <div class="form-group">
                    <input type="text" name="security_answer_1" required placeholder="Your answer">
                </div>
                <div class="question"><?php echo htmlspecialchars($_SESSION['security_question_2']); ?></div>
                <div class="form-group">
                    <input type="text" name="security_answer_2" required placeholder="Your answer">
                </div>
                <button type="submit" class="btn">Verify Answers</button>
            <?php endif; ?>
            
            <?php if ($show_reset_form): ?>
                <input type="hidden" name="action" value="reset_password">
                <h2>Set New Furniture Home Password</h2>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="8" 
                           placeholder="At least 8 characters">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8" 
                           placeholder="Repeat your password">
                </div>
                <button type="submit" class="btn">Reset Password</button>
            <?php endif; ?>
            
            <div class="links">
                <a href="#" onclick="showForm('loginForm'); return false;">Back to Login</a>
            </div>
        </form>

        <script>
            function showForm(formId) {
                document.querySelectorAll('.form-container').forEach(form => {
                    form.classList.remove('active');
                });
                document.getElementById(formId).classList.add('active');
            }

            // Show active form based on state
            <?php if ($show_security_form || $show_reset_form): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showForm('forgotForm');
            });
            <?php endif; ?>
        </script>
    </div>
</body>
</html>
