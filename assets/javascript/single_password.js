window.addEventListener("load", () => {
    let password_1 = document.getElementById("password_1");
    let show_1 = document.getElementById("show_1");
    let hide_1 = document.getElementById("hide_1");
    function show_or_hide() {
        if(password_1.type === "password") {
            password_1.type = "text";
            show_1.style.display = "none";
            hide_1.style.display = "inline";
        } else {
            password_1.type = "password";
            show_1.style.display = "inline";
            hide_1.style.display = "none";
        }
    }
    show_1.addEventListener("click", () => {
        show_or_hide();
    })
    hide_1.addEventListener("click", () => {
        show_or_hide();
    });
})