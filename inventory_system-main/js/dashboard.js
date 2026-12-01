window.addEventListener("auth", function () {
    var user = JSON.parse(session_details);
    var role = String(user.role || "").toLowerCase();

    $("#profile_name").text(user.full_name);
    $("#welcome_name").text(user.full_name);
    $("#welcome_role")
        .text(user.role)
        .removeClass("role-admin role-staff")
        .toggleClass("role-admin", role === "admin")
        .toggleClass("role-staff", role === "staff");
    if (role === "admin") {
        $(".admin-only").removeClass("d-none");
    }
});

$(document).ready(function () {
    $("#todayDate").text(new Date().toLocaleDateString(undefined, {
        weekday: "short",
        month: "short",
        day: "numeric",
        year: "numeric"
    }));

    $("#sidebarCollapse").on("click", function () {
        $("body").toggleClass("sidebar-collapsed");

        var collapsed = $("body").hasClass("sidebar-collapsed");
        $(this).attr("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
        $(this).attr("title", collapsed ? "Expand sidebar" : "Collapse sidebar");
    });

    get_products();
});

function get_products() {
    $.get("php/api/get_products.php", function (response) {
        if (response.status !== 1) {
            console.error(response.message || "Could not load products.");
            return;
        }

        const products = response.data;

        let lowStock = 0;
        let active = 0;
        let unconfirmed = 0;
        let quantityInHand = 0;

        for (let i = 0; i < products.length; i++) {
            const quantity = Number(products[i].quantity);
            const minimum = Number(products[i].min_stock_threshold);
            quantityInHand += quantity;

            if (quantity <= minimum) {
                lowStock++;
            }

            if (quantity > 0) {
                active++;
            } else {
                unconfirmed++;
            }
        }

        const total = products.length;
        const activePercent = total > 0
            ? Math.round((active / total) * 100)
            : 0;

        $("#low_stock_count").text(lowStock);
        $("#low_stock_badge").text(lowStock);
        $("#all_items_count").text(total);
        $("#all_items_badge").text(total);
        $("#unconfirmed_items_count").text(unconfirmed);
        $("#count_products").text(active);
        $("#quantity_in_hand").text(quantityInHand);
        $("#active_items_percent").text(activePercent + "%");
        $("#ring_value").text(activePercent + "%");
        $("#active_items_ring").css("--active-percent", activePercent);
        $("#active_items_ring").attr(
            "aria-label",
            active + " active items out of " + total
        );
    }, "json").fail(function (error) {
        console.error("Could not load products.", error);
    });
}
