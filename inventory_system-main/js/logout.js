$(document).on("click", "#logoutButton", function () {
    // Ask the server to clear the session before returning to the login page.
    $.get("php/ac/logout.php", function (response) {
        if (response.success) {
            location.replace("login.html");
        } else {
            showToast("Could not log out. Please try again user.", "error");
        } 
    }, "json").fail(function () {
        showToast("Could not log out. Please try again user.", "error");
    });
});
