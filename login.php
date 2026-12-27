<?php
require_once "includes/db.php";
require_once "includes/auth.php";

$error = "";
$email = "";
$role  = "student";

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role     = $_POST["role"] ?? "student";

    if ($email == "" || $password == "")
    {
        $error = "Enter your email and password.";
    }
    else
    {
        $sql  = "SELECT id, name, password_hash, role FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // The password and the chosen role must both match
        if ($user && password_verify($password, $user["password_hash"]) && $user["role"] == $role)
        {
            session_regenerate_id(true);
            $_SESSION["user_id"]      = $user["id"];
            $_SESSION["name"]         = $user["name"];
            $_SESSION["role"]         = $user["role"];
            $_SESSION["message"]      = "Welcome, " . $user["name"] . ".";
            $_SESSION["message_type"] = "success";

            // Admins go to the requests, students to the collection points
            header("Location: " . ($user["role"] == "admin" ? "requests/index.php" : "collection_points/index.php"));
            exit;
        }

        $error = "Wrong email, password or role.";
    }
}

$base       = "";
$page_title = "Log in";
require "includes/header.php";
?>

<style>
    /* Highlight the chosen role button */
    .role-switch input:checked + label {
        background: #15803d;
        color: #fff;
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">

                <h1 class="h3 text-center mb-4">Log in</h1>

                <?php if ($error != ""): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="post">

                    <!-- Role buttons -->
                    <div class="role-switch btn-group d-flex mb-3">
                        <input type="radio" class="sr-only" id="role-student" name="role" value="student"
                               <?php if ($role == "student") echo "checked"; ?>>
                        <label class="btn btn-outline-success w-100 mb-0" for="role-student">Student</label>

                        <input type="radio" class="sr-only" id="role-admin" name="role" value="admin"
                               <?php if ($role == "admin") echo "checked"; ?>>
                        <label class="btn btn-outline-success w-100 mb-0" for="role-admin">Admin</label>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo e($email); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-success btn-block">Log in</button>

                </form>

                <p class="text-center small mt-3 mb-0">
                    No account yet? <a href="register.php">Register here</a>
                </p>

            </div>
        </div>
    </div>
</div>

<?php require "includes/footer.php"; ?>