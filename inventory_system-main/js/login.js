$(document).ready(function () {
    // Submit credentials in the background so login feedback can use toasts.
    $("#login").on("submit", function (e) {
        e.preventDefault();
        login();
    });
});

function login() {
    var formData = $("#login").serialize();
    // Replace the form with a loading view while the server checks credentials.
    $("#loginScreen").prop("hidden", true);
    $("#loading").prop("hidden", false);

    $.post("php/ac/login.php", formData, function (response) {
        if (response.success) {
            // The dashboard consumes this flag to show the successful-login toast.
            location.replace("dashboard.html?login=success");
        } else {
            $("#loading").prop("hidden", true);
            $("#loginScreen").prop("hidden", false);
            showToast("Wrong username or password", "error");
        }
    }, "json").fail(function () {
        $("#loading").prop("hidden", true);
        $("#loginScreen").prop("hidden", false);
        showToast("Unable to sign in. Please try again.", "error");
    });
}

