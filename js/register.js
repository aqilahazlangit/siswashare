// Check the registration form before it is sent
function checkRegister() {
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;
    const confirm = document.getElementById("confirm").value;

    let valid = true;

    // Show or clear the error under one field
    function check(field, isOk, message) {
        document.getElementById(field + "-error").textContent = isOk ? "" : message;

        if (!isOk) {
            valid = false;
        }
    }

    check("name", name.length >= 3 && name.length <= 100, "Name must be 3 to 100 characters.");
    check("email", /^\S+@\S+\.\S+$/.test(email), "Enter a valid email address.");
    check("password", password.length >= 8, "Password must be at least 8 characters.");
    check("confirm", password === confirm, "The passwords do not match.");

    return valid;
}