var session_details;

$(document).ready(function () {
    $.getJSON("php/data/get_user_session.php")
        .done(function (user) {
            if (!user.success) {
                location.replace("login.html");
                return;
            }

            session_details = JSON.stringify(user);
            window.dispatchEvent(new CustomEvent("auth"));
            sendHeartbeat();
            window.setInterval(sendHeartbeat, 60000);
        })
        .fail(function () {
            location.replace("login.html");
        });
});

function sendHeartbeat() {
    $.post("php/data/heartbeat.php").fail(function (error) {
        console.error("Could not update online status.", error);
    });
}