document.addEventListener("DOMContentLoaded", () => {
    const toggleButtons = document.querySelectorAll(".password-toggle");

    toggleButtons.forEach((button) => {
        const targetId = button.getAttribute("data-target");
        if (!targetId) {
            return;
        }

        const input = document.getElementById(targetId);
        if (!input) {
            return;
        }

        const text = button.querySelector(".password-toggle-text");

        button.addEventListener("click", () => {
            const isPassword = input.type === "password";
            input.type = isPassword ? "text" : "password";
            button.classList.toggle("is-visible", isPassword);
            button.setAttribute("aria-label", isPassword ? "Hide password" : "Show password");
            button.setAttribute("title", isPassword ? "Hide password" : "Show password");

            if (text) {
                text.textContent = isPassword ? "Hide" : "Show";
            }
        });
    });
});
