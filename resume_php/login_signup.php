<?php
session_start();
$host = 'localhost';
$port = '5432';
$dbname = 'resume_db';  
$user = 'postgres';      
$password = 'staydead09';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login_signup.php"); 
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['login_username']);
    $password = trim($_POST['login_password']);
    $email = trim($_POST['login_email']);

    if (empty($username) || empty($password) || empty($email)) {
        $login_error = "All fields are required!";
    } else {
        try {
            $sql = "SELECT id, username, password, email FROM resume_users WHERE username = :username AND email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                if (password_verify($password, $result['password'])) {
                    $_SESSION['username'] = $username;
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_id'] = $result['id'];
                    $_SESSION['email'] = $result['email'];
                    
                    header("Location: resume.php");
                    exit();
                } else {
                    $login_error = "Invalid Username, Email or Password";
                }
            } else {
                $login_error = "Invalid Username, Email or Password";
            }
            
        } catch(PDOException $e) {
            $login_error = "Database error: " . $e->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $username = trim($_POST['reg_username']);
    $password = trim($_POST['reg_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $email = trim($_POST['reg_email']);

    if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
        $reg_error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $reg_error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $reg_error = "Password must be at least 6 characters long!";
    } else {
        try {
            $check_sql = "SELECT * FROM resume_users WHERE username = :username OR email = :email";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->bindParam(':username', $username);
            $check_stmt->bindParam(':email', $email);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $reg_error = "Username or Email already exists!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Get default resume data from database
                try {
                    $default_resume_sql = "SELECT * FROM default_resume ORDER BY id DESC LIMIT 1";
                    $default_resume_stmt = $pdo->query($default_resume_sql);
                    $default_resume = $default_resume_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($default_resume) {
                        // Use the default resume data from database
                        $full_name = $default_resume['full_name'];
                        $location = $default_resume['location'];
                        $phone = $default_resume['phone'];
                        $objective = $default_resume['objective'];
                        $education = $default_resume['education'];
                        $skills = $default_resume['skills'];
                        $projects = $default_resume['projects'];
                        $experience = $default_resume['experience'];
                        $organizations = $default_resume['organizations'];
                    } else {
                        // Fallback: create empty resume data if no default exists
                        $full_name = ucwords($username);
                        $location = '';
                        $phone = '';
                        $objective = '';
                        $education = json_encode([
                            'school' => '',
                            'degree' => '',
                            'graduation' => '',
                            'location' => ''
                        ]);
                        $skills = json_encode([
                            'programming' => [],
                            'web' => [],
                            'mobile' => [],
                            'databases' => [],
                            'tools' => []
                        ]);
                        $projects = json_encode([[
                            'title' => '',
                            'points' => [],
                            'technologies' => ''
                        ]]);
                        $experience = json_encode([]);
                        $organizations = json_encode([]);
                    }
                } catch (PDOException $e) {
                    // If default_resume table doesn't exist, use empty data
                    $full_name = ucwords($username);
                    $location = '';
                    $phone = '';
                    $objective = '';
                    $education = json_encode([
                        'school' => '',
                        'degree' => '',
                        'graduation' => '',
                        'location' => ''
                    ]);
                    $skills = json_encode([
                        'programming' => [],
                        'web' => [],
                        'mobile' => [],
                        'databases' => [],
                        'tools' => []
                    ]);
                    $projects = json_encode([[
                        'title' => '',
                        'points' => [],
                        'technologies' => ''
                    ]]);
                    $experience = json_encode([]);
                    $organizations = json_encode([]);
                }
                
                $insert_sql = "INSERT INTO resume_users 
                              (username, password, email, full_name, location, phone, objective, 
                               education, skills, projects, experience, organizations) 
                              VALUES (:username, :password, :email, :full_name, :location, :phone, 
                                      :objective, :education, :skills, :projects, :experience, :organizations)";
                
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->bindParam(':username', $username);
                $insert_stmt->bindParam(':password', $hashed_password);
                $insert_stmt->bindParam(':email', $email);
                $insert_stmt->bindParam(':full_name', $full_name);
                $insert_stmt->bindParam(':location', $location);
                $insert_stmt->bindParam(':phone', $phone);
                $insert_stmt->bindParam(':objective', $objective);
                $insert_stmt->bindParam(':education', $education);
                $insert_stmt->bindParam(':skills', $skills);
                $insert_stmt->bindParam(':projects', $projects);
                $insert_stmt->bindParam(':experience', $experience);
                $insert_stmt->bindParam(':organizations', $organizations);
                
                if ($insert_stmt->execute()) {
                    $reg_success = "Registration successful! Please login.";
                } else {
                    $reg_error = "Registration failed. Please try again.";
                }
            }
        } catch(PDOException $e) {
            $reg_error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Sign Up - Resume Builder</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
        .form-wrapper {
            padding: 40px;
        }
        h2 {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #5568d3;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
            text-align: center;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
            text-align: center;
        }
        .switch-form {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .switch-form a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .switch-form a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <!-- Login Form -->
            <div class="form-wrapper" id="login-form">
                <h2>Welcome Back</h2>
                <form action="" method="post">
                    <div class="form-group">
                        <label for="login_username">Username:</label>
                        <input type="text" id="login_username" name="login_username" required 
                               value="<?php echo isset($_POST['login_username']) ? htmlspecialchars($_POST['login_username']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="login_email">Email:</label>
                        <input type="email" id="login_email" name="login_email" required 
                               value="<?php echo isset($_POST['login_email']) ? htmlspecialchars($_POST['login_email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="login_password">Password:</label>
                        <input type="password" id="login_password" name="login_password" required>
                    </div>
                    <button type="submit" name="login">Login</button>
                    
                    <?php if (isset($login_error)): ?>
                        <p class="error"><?php echo $login_error; ?></p>
                    <?php endif; ?>
                    
                    <p class="switch-form">
                        Don't have an account? <a href="#" onclick="showRegister(); return false;">Sign up</a>
                    </p>
                </form>
            </div>

            <!-- Registration Form -->
            <div class="form-wrapper" id="register-form" style="display: none;">
                <h2>Create Account</h2>
                <form action="" method="post">
                    <div class="form-group">
                        <label for="reg_username">Username:</label>
                        <input type="text" id="reg_username" name="reg_username" required 
                               value="<?php echo isset($_POST['reg_username']) ? htmlspecialchars($_POST['reg_username']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="reg_email">Email:</label>
                        <input type="email" id="reg_email" name="reg_email" required 
                               value="<?php echo isset($_POST['reg_email']) ? htmlspecialchars($_POST['reg_email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="reg_password">Password:</label>
                        <input type="password" id="reg_password" name="reg_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="register">Sign Up</button>
                    
                    <?php if (isset($reg_error)): ?>
                        <p class="error"><?php echo $reg_error; ?></p>
                    <?php endif; ?>
                    <?php if (isset($reg_success)): ?>
                        <p class="success"><?php echo $reg_success; ?></p>
                    <?php endif; ?>
                    
                    <p class="switch-form">
                        Already have an account? <a href="#" onclick="showLogin(); return false;">Login</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showRegister() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('register-form').style.display = 'block';
        }
        
        function showLogin() {
            document.getElementById('register-form').style.display = 'none';
            document.getElementById('login-form').style.display = 'block';
        }
        
        <?php if (isset($reg_success)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showRegister();
                setTimeout(function() {
                    showLogin();
                }, 3000);
            });
        <?php endif; ?>
        
        <?php if (isset($reg_error)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showRegister();
            });
        <?php endif; ?>
    </script>
</body>
</html>