var stockLogsTable;

// Only administrators can view this page's reports.
window.addEventListener("auth", function () {
    var session = JSON.parse(session_details);

    if (String(session.role || "").toLowerCase() !== "admin") {
        location.replace("dashboard.html");
        return;
    }

    $("#profile_name").text(session.full_name);
    $("#reportContent").removeAttr("hidden");
    loadAdminReport();
    window.setInterval(loadAdminReport, 30000);
});

$(document).ready(function () {
    // DataTables supplies the activity table's search, sorting, and pagination.
    stockLogsTable = $("#productAdditionsTable").DataTable({
        columns: [
            { data: "product_name", render: $.fn.dataTable.render.text() },
            { data: "product_id", render: $.fn.dataTable.render.text() },
            { data: "quantity_change", render: $.fn.dataTable.render.text() },
            { data: "added_by", render: $.fn.dataTable.render.text() },
            { data: "platform", render: $.fn.dataTable.render.text() },
            { data: "created_at", render: $.fn.dataTable.render.text() }
        ],
        pageLength: 10,
        lengthChange: false,
        order: [],
        language: {
            emptyTable: "No stock activity found.",
            zeroRecords: "No matching activity found."
        }
    });

    $("#sidebarCollapse").on("click", function () {
        $("body").toggleClass("sidebar-collapsed");
    });

    $("#onlineUserSearch").on("input", function () {
        filterOnlineUsers($(this).val());
    });

    // Submit the modal form to the admin-only user-creation endpoint.
    $("#addUserForm").on("submit", function (event) {
        event.preventDefault();

        var form = this;
        var button = $("#saveNewUserButton").prop("disabled", true);

        $.post("php/api/add_user.php", $(form).serialize(), function (response) {
            if (response.status !== "success") {
                showToast(response.message || "Could not create the user.", "error");
                return;
            }

            form.reset();
            bootstrap.Modal.getInstance(document.getElementById("addUserModal")).hide();
            showToast(response.message || "User added successfully.", "success");
        }, "json").fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Could not create the user.";
            showToast(message, "error");
        }).always(function () {
            button.prop("disabled", false);
        });
    });
});

function loadAdminReport() {
    // Refresh activity and online-user data from the admin report endpoint.
    $.getJSON("php/api/get_admin_report.php", function (response) {
        if (response.status !== "success") {
            showReportError(response.message);
            return;
        }

        showStockLogs(response.stock_logs);
        showOnlineUsers(response.online_users);
    }).fail(function () {
        showReportError("Could not load reports.");
    });
}

function showStockLogs(logs) {
    // Update rows through DataTables so its search and page state stay in sync.
    stockLogsTable.clear();
    $("#productActivityError").prop("hidden", true).empty();

    for (var i = 0; i < logs.length; i++) {
        var log = logs[i];
        stockLogsTable.row.add({
            product_name: log.product_name || "Product #" + log.product_id,
            product_id: log.product_id,
            quantity_change: log.quantity_change,
            added_by: log.added_by || "User #" + log.user_id,
            platform: log.platform || "Unknown",
            created_at: log.created_at
        });
    }

    stockLogsTable.draw(false);
}

function showOnlineUsers(users) {
    var body = $("#onlineUsersBody");
    body.empty();
    $("#onlineCount").text(users.length);

    if (users.length === 0) {
        body.html("<tr><td colspan='3' class='text-center text-secondary py-4'>No users are currently online.</td></tr>");
        return;
    }

    for (var i = 0; i < users.length; i++) {
        var user = users[i];
        var row = $("<tr>");
        row.append($("<td>").text(user.full_name));
        row.append($("<td>").text(user.role));
        row.append($("<td>").text(user.last_seen));
        body.append(row);
    }

    filterOnlineUsers($("#onlineUserSearch").val());
}

// Keep the topbar search focused on the online-user list.
function filterOnlineUsers(searchText) {
    var search = String(searchText || "").toLowerCase();

    $("#onlineUsersBody tr").each(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(search) !== -1);
    });
}

function showReportError(message) {
    // Clear stale results and show the request error in both report sections.
    stockLogsTable.clear().draw();
    $("#productActivityError").text(message).prop("hidden", false);
    $("#onlineUsersBody").html(
        $("<tr>").append($("<td>").attr("colspan", 3).addClass("text-center text-danger py-4").text(message))
    );
}
