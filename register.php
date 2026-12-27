<?php
require_once "includes/db.php";
require_once "includes/auth.php";

$errors = array();
$name   = "";
$email  = "";

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    $name     = trim($_POST["name"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm"] ?? "";


    /* ---------- Check the input ---------- */

    if (strlen($name) < 3 || strlen($name) > 100)
    {
        $errors["name"] = "Name must be 3 to 100 characters.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)
    {
        $errors["email"] = "Enter a valid email address.";
    }

    if (strlen($password) < 8)
    {
        $errors["password"] = "Password must be at least 8 characters.";
    }

    if ($password != $confirm)
    {
        $errors["confirm"] = "The passwords do not match.";
    }


    /* ---------- Check for a duplicate email ---------- */

    if (count($errors) == 0)
    {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0)
        {
            $errors["email"] = "This email is already registered.";
        }
    }


    /* ---------- Save the new account ---------- */

    if (count($errors) == 0)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql  = "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hash);

        if (mysqli_stmt_execute($stmt))
        {
            $_SESSION["message"]      = "Account created. You can log in now.";
            $_SESSION["message_type"] = "success";

            header("Location: login.php");
            exit;
        }

        $errors["save"] = "Sorry, your account could not be created.";
    }
}

$base       = "";
$page_title = "Register";
require "includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">

                <h1 class="h3 text-center mb-4">Register</h1>

                <?php if (isset($errors["save"])): ?>
                    <div class="alert alert-danger"><?php echo e($errors["save"]); ?></div>
                <?php endif; ?>

                <form method="post" onsubmit="return checkRegister()" novalidate>

                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?php echo e($name); ?>">
                        <small class="text-danger" id="name-error"><?php echo e($errors["name"] ?? ""); ?></small>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo e($email); ?>">
                        <small class="text-danger" id="email-error"><?php echo e($errors["email"] ?? ""); ?></small>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="text-danger" id="password-error"><?php echo e($errors["password"] ?? ""); ?></small>
                    </div>

                    <div class="form-group">
                        <label for="confirm">Confirm password</label>
                        <input type="password" class="form-control" id="confirm" name="confirm">
                        <small class="text-danger" id="confirm-error"><?php echo e($errors["confirm"] ?? ""); ?></small>
                    </div>

                    <button type="submit" class="btn btn-success btn-block">Register</button>

                </form>

                <p class="text-center small mt-3 mb-0">
                    Already have an account? <a href="login.php">Log in here</a>
                </p>

            </div>
        </div>
    </div>
</div>

<script src="js/register.js"></script>

<?php require "includes/footer.php"; ?>