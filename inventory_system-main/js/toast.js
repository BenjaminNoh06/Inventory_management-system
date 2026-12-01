(function ($) {
    // Choose a readable default heading for each toast severity.
    var headings = {
        success: "Success",
        error: "Error",
        warning: "Warning",
        info: "Notice"
    };

    // Reuse the jQuery toast plugin for consistent success and error messages.
    window.showToast = function (message, type, heading) {
        type = headings[type] ? type : "info";
        $.toast({
            heading: heading || headings[type],
            text: message,
            icon: type,
            position: "top-right",
            loader: true,
            loaderBg: "#9EC600"
        });
    };

    // The login page redirects here with a one-time query flag after sign-in.
    $(function () {
        var url = new URL(window.location.href);

        if (url.searchParams.get("login") === "success") {
            url.searchParams.delete("login");
            window.history.replaceState(window.history.state, "", url.pathname + url.search + url.hash);
            $.toast({
                heading: "Success",
                text: "You signed in successfully.",
                icon: "success",
                position: "top-right",
                loader: true,
                loaderBg: "#9EC600"
            });
        }
    });
})(window.jQuery);
