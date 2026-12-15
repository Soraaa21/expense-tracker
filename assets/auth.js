document.addEventListener("DOMContentLoaded", function () {

    // Reusable password Show/Hide function
    function setupPasswordToggle(inputId, buttonId) {

        const input = document.getElementById(inputId);
        const button = document.getElementById(buttonId);

        if (!input || !button) return;

        button.addEventListener("click", function () {

            const isHidden = input.type === "password";

            input.type = isHidden ? "text" : "password";

            button.textContent = isHidden ? "Hide" : "Show";

            button.setAttribute(
                "aria-pressed",
                String(isHidden)
            );

        });
    }

    // Login and registration password
    setupPasswordToggle("password", "togglePassword");

    // Confirm password
    setupPasswordToggle(
        "confirm_password",
        "toggleConfirmPassword"
    );

    // Live password validation
    const password = document.getElementById("password");

    const confirmPassword =
        document.getElementById("confirm_password");

    const passwordHint =
        document.getElementById("passwordHint");

    if (password && confirmPassword && passwordHint) {

        function validatePasswords() {

            if (
                confirmPassword.value !== "" &&
                password.value !== confirmPassword.value
            ) {

                confirmPassword.setCustomValidity(
                    "Passwords do not match."
                );

                passwordHint.textContent =
                    "Passwords do not match.";

                passwordHint.classList.add(
                    "password-mismatch"
                );

            } else {

                confirmPassword.setCustomValidity("");

                passwordHint.textContent =
                    "Use at least 8 characters.";

                passwordHint.classList.remove(
                    "password-mismatch"
                );

            }

        }

        password.addEventListener(
            "input",
            validatePasswords
        );

        confirmPassword.addEventListener(
            "input",
            validatePasswords
        );

    }

});