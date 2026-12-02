// Shared state used by product cards, edit controls, and image uploads.
var canManageProducts = false;
var selectedProduct = null;

if (typeof Dropzone !== "undefined") {
    Dropzone.autoDiscover = false;
}

window.addEventListener("auth", function () {
    var json = JSON.parse(session_details);
    $("#profile_name").text(json.full_name);
    canManageProducts = String(json.role || "").toLowerCase() === "admin";

    // Only administrators can create categories, edit details, or delete products.
    if (canManageProducts) {
        $("#addProductButton").removeAttr("hidden");
        $("#addCategoryButton").removeAttr("hidden");
        $(".admin-only").removeClass("d-none");
    }

    loadCards();
});

$(document).ready(function () {
    $("#addProductButton").on("click", function () {
        loadCategories();
    });

    $("#addCategoryButton").on("click", function () {
        $("#formAddCategory")[0].reset();
    });

    // Send category form data to the admin-only category endpoint.
    $("#formAddCategory").on("submit", function (event) {
        event.preventDefault();

        var form = this;
        var button = $("#saveCategoryButton").prop("disabled", true);

        $.post("php/api/add_category.php", $(form).serialize(), function (response) {
            if (response.status !== "success") {
                showToast(response.message || "Could not add the category.", "error");
                return;
            }

            form.reset();
            bootstrap.Modal.getInstance(document.getElementById("modalAddCategory")).hide();
            // Refresh both category selectors and preselect the new category for Add Product.
            loadCategories(function () {
                $("#productCategoryId").val(response.category_id);
            });
            showToast(response.message || "Category added successfully.", "success");
        }, "json").fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Could not add the category.";
            showToast(message, "error");
        }).always(function () {
            button.prop("disabled", false);
        });
    });

    // Copy the selected card's values into the product-edit modal.
    $("#editProductButton").on("click", function () {
        if (!selectedProduct) {
            showToast("Select a product to edit.", "error");
            return;
        }

        $("#editProductId").val(selectedProduct.id);
        $("#editProductSku").val(selectedProduct.sku);
        $("#editProductName").val(selectedProduct.name);
        $("#editProductDescription").val(selectedProduct.description);
        $("#editUnitPrice").val(selectedProduct.unit_price);
        $("#editMinimumStock").val(selectedProduct.min_stock_threshold);

        // Load current category options before opening the edit form.
        loadCategories(function () {
            $("#editProductCategoryId").val(selectedProduct.category_id);

            var detailsElement = document.getElementById("modalProductDetails");
            var editElement = document.getElementById("modalEditProduct");
            var detailsModal = bootstrap.Modal.getInstance(detailsElement);

            if (detailsModal) {
                detailsElement.addEventListener("hidden.bs.modal", function () {
                    bootstrap.Modal.getOrCreateInstance(editElement).show();
                }, { once: true });
                detailsModal.hide();
            } else {
                bootstrap.Modal.getOrCreateInstance(editElement).show();
            }
        });
    });

    // Save edited product details without changing its stock quantity.
    $("#formEditProduct").on("submit", function (event) {
        event.preventDefault();

        var form = this;
        var button = $("#saveProductDetailsButton").prop("disabled", true);

        $.post("php/api/update_product.php", $(form).serialize(), function (response) {
            if (response.status !== "success") {
                showToast(response.message || "Could not update the product.", "error");
                return;
            }

            bootstrap.Modal.getInstance(document.getElementById("modalEditProduct")).hide();
            loadCards();
            showToast(response.message || "Product details updated.", "success");
        }, "json").fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Could not update the product.";
            showToast(message, "error");
        }).always(function () {
            button.prop("disabled", false);
        });
    });

    $("#sidebarCollapse").on("click", function () {
        $("body").toggleClass("sidebar-collapsed");

        var collapsed = $("body").hasClass("sidebar-collapsed");
        $(this).attr("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
        $(this).attr("title", collapsed ? "Expand sidebar" : "Collapse sidebar");
    });
});

var dropzone = null;

if (typeof Dropzone !== "undefined") {
    // Keep uploads manual so the product is saved only after its image is uploaded.
    dropzone = new Dropzone("#productDropzone", {
        url: "php/api/upload_image.php",
        paramName: "image",
        maxFiles: 1,
        maxFilesize: 5,
        acceptedFiles: "image/jpeg,image/png,image/gif,image/webp",
        addRemoveLinks: true,
        autoProcessQueue: false,
        dictDefaultMessage: "Drop an image here or click to browse",
        dictRemoveFile: "Remove"
    });
} else {
    $("#productDropzone").html(
        '<input type="file" id="productImageFallback" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">'
    );
}

function escapeHtml(value) {
    // Product data is inserted into HTML templates, so escape it before rendering.
    return $("<div>").text(value == null ? "" : value).html();
}

function loadCategories(onLoaded) {
    // Populate both the add-product and edit-product category selectors.
    $.get("php/api/get_categories.php", function (response) {
        if (response.status !== "success") {
            showToast(response.message || "Could not load categories.", "error");
            return;
        }

        $("#productCategoryId, #editProductCategoryId").each(function () {
            var categoryDropdown = $(this);
            var selectedCategoryId = categoryDropdown.val();
            categoryDropdown.empty().append('<option value="">Select a category</option>');

            $.each(response.data, function (index, category) {
                var option = $("<option></option>");
                option.val(category.id);
                option.text(category.name);
                categoryDropdown.append(option);
            });

            categoryDropdown.val(selectedCategoryId);
        });

        if (onLoaded) {
            onLoaded(response.data);
        }
    }, "json").fail(function () {
        showToast("Could not load categories.", "error");
    });
}

function loadCards() {
    // Fetch active products and render each one as an inventory card.
    $.get("php/api/get_full_table.php", function (res) {
        var cards = $("#inventoryCards");
        cards.empty();

        if (res.status === 1 && res.data.length > 0) {
            $.each(res.data, function (_, product) {
                var image = product.image_path
                    ? '<img src="' + escapeHtml(product.image_path) + '" alt="' + escapeHtml(product.name) + '">'
                    : '<span class="text-secondary">No Image</span>';

                var card = $(`
                    <article class="product-card" data-id="${product.id}">
                        <div class="product-card-image">${image}</div>
                        <div class="product-card-body">
                            <div class="product-card-name">${escapeHtml(product.name)}</div>
                            <div class="product-card-info">
                                <span>SKU: ${escapeHtml(product.sku || "-")}</span>
                                <span class="fw-semibold text-dark">${escapeHtml(product.quantity)} available</span>
                            </div>
                            <div class="product-card-actions d-flex justify-content-between align-items-center">
                                <div class="input-group input-group-sm quantity-control">
                                    <span class="input-group-text">Qty</span>
                                    <input type="number" class="form-control quantity-input" min="1" value="1" aria-label="Quantity to change">
                                    <button type="button" class="btn btn-outline-success btn-add-quantity" data-id="${product.id}" title="Add quantity">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-remove-quantity" data-id="${product.id}" title="Remove quantity">
                                        <i class="bi bi-dash-lg"></i>
                                    </button>
                                </div>
                                ${canManageProducts ? `
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="${product.id}" title="Delete Product">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                ` : ""}
                            </div>
                        </div>
                    </article>
                `);

                // Cache the product on its card for the details modal.
                card.data("product", product);
                card.find(".product-card-image img").on("error", function () {
                    $(this).parent().html('<span class="text-secondary">No Image</span>');
                });

                cards.append(card);
            });
        } else {
            cards.html('<div class="text-secondary py-5">No products found.</div>');
        }
    }, "json").fail(function () {
        $("#inventoryCards").html('<div class="text-danger py-5">Could not load products.</div>');
    });
}

function saveProduct() {
    var formData = {
        sku: $("#productSku").val(),
        name: $("#productName").val(),
        description: $("#productDescription").val(),
        unit_price: $("#unitPrice").val(),
        quantity: $("#productQuantity").val(),
        min_stock_threshold: $("#minimumStock").val(),
        image_path: $("#productImagePath").val(),
        category_id: $("#productCategoryId").val()
    };

    // Save the product only after any selected image has finished uploading.
    $.post("php/api/add_product.php", formData, function (response) {
        if (response.status === "success") {
            $("#formAddProduct")[0].reset();
            $("#productImagePath").val("");
            if (dropzone) {
                dropzone.removeAllFiles(true);
            }

            var modal = bootstrap.Modal.getInstance(document.getElementById("modalAddProduct"));
            if (modal) {
                modal.hide();
            }

            loadCards();
            showToast(response.message || "Product added successfully.", "success");
        } else {
            showToast(response.message || "Could not add the product.", "error");
        }
    }, "json").fail(function (xhr) {
        var message = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : "Could not add the product.";
        showToast(message, "error");
    });
}

// Upload an optional image first, then submit the new product record.
$("#formAddProduct").on("submit", function (e) {
    e.preventDefault();

    if (dropzone && dropzone.files.length > 0) {
        dropzone.processQueue();
    } else if (!dropzone && document.getElementById("productImageFallback").files.length > 0) {
        var formData = new FormData();
        formData.append("image", document.getElementById("productImageFallback").files[0]);

        $.ajax({
            url: "php/api/upload_image.php",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function (response) {
                if (response.status === "success") {
                    $("#productImagePath").val(response.image_path);
                    saveProduct();
                } else {
                    showToast(response.message || "Could not upload the image.", "error");
                }
            },
            error: function () {
                showToast("Could not upload the image.", "error");
            }
        });
    } else {
        $("#productImagePath").val("");
        saveProduct();
    }
});

if (dropzone) {
    dropzone.on("success", function (file, response) {
        // Dropzone may return JSON as text; parse it before checking the upload result.
        if (typeof response === "string") {
            try {
                response = JSON.parse(response);
            } catch (error) {
                showToast("The image server returned an invalid response.", "error");
                return;
            }
        }

        if (response.status === "success") {
            $("#productImagePath").val(response.image_path);
            saveProduct();
        } else {
            showToast(response.message || "Could not upload the image.", "error");
        }
    });

    dropzone.on("error", function (file, response) {
        var message = typeof response === "string"
            ? response
            : (response.message || "Could not upload the image.");
        showToast(message, "error");
    });
}

// Open the detail modal when a product card is clicked.
$(document).on("click", ".product-card", function (e) {
    if ($(e.target).closest(".btn-delete, .btn-add-quantity, .btn-remove-quantity, .quantity-control").length) {
        return;
    }

    var productId = $(this).data("id");
    var card = $(this);
    var product = card.data("product");
    var imageSource = card.find(".product-card-image img").attr("src");

    if (!product) {
        return;
    }

    // Fill the details modal from the cached product and open it.
    $("#modalProductDetailsLabel").text(product.name);
    // Keep the selected product available to the edit-details button.
    selectedProduct = product;
    $("#editProductButton").data("id", productId).prop("hidden", !canManageProducts);

    if (imageSource) {
        $("#detailsImage").html('<img src="' + escapeHtml(imageSource) + '" alt="' + escapeHtml(product.name) + '">');
    } else {
        $("#detailsImage").html('<span class="text-secondary">No Image</span>');
    }

    $("#detailsList").html(
        '<dt class="col-5">Product ID</dt><dd class="col-7">' + escapeHtml(product.id) + '</dd>' +
        '<dt class="col-5">SKU</dt><dd class="col-7">' + escapeHtml(product.sku || "-") + '</dd>' +
        '<dt class="col-5">Description</dt><dd class="col-7">' + escapeHtml(product.description || "-") + '</dd>' +
        '<dt class="col-5">Unit Price</dt><dd class="col-7">' + escapeHtml(product.unit_price) + '</dd>' +
        '<dt class="col-5">Quantity</dt><dd class="col-7">' + escapeHtml(product.quantity) + '</dd>' +
        '<dt class="col-5">Minimum Stock</dt><dd class="col-7">' + escapeHtml(product.min_stock_threshold) + '</dd>' +
        '<dt class="col-5">Category</dt><dd class="col-7">' + escapeHtml(product.category_name || "-") + '</dd>' +
        '<dt class="col-5">Image Path</dt><dd class="col-7 text-break">' + escapeHtml(product.image_path || "-") + '</dd>' +
        '<dt class="col-5">Updated</dt><dd class="col-7">' + escapeHtml(product.updated_at) + '</dd>'
    );

    $("#saveProductImage").data("id", productId);
    $("#editProductImage").val("");
    new bootstrap.Modal(document.getElementById("modalProductDetails")).show();
});

// Preview a selected image before the user uploads it.
$("#editProductImage").on("change", function () {
    var file = this.files[0];

    if (file) {
        var reader = new FileReader();
        reader.onload = function (event) {
            $("#detailsImage").html(
                '<img src="' + event.target.result + '" alt="New product picture">'
            );
        };
        reader.readAsDataURL(file);
    }
});

// Save the replacement image for the product shown in the details modal.
$(document).on("click", "#saveProductImage", function () {
    var productId = $(this).data("id");
    var imageInput = document.getElementById("editProductImage");

    if (!imageInput.files.length) {
        showToast("Please select a picture first.", "warning");
        return;
    }

    var formData = new FormData();
    formData.append("id", productId);
    formData.append("image", imageInput.files[0]);

    $.ajax({
        url: "php/api/update_product_image.php",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            if (response.status === "success") {
                $("#editProductImage").val("");
                loadCards();
                bootstrap.Modal.getInstance(document.getElementById("modalProductDetails")).hide();
                showToast(response.message || "Picture updated successfully.", "success");
            } else {
                showToast(response.message || "Could not update the picture.", "error");
            }
        },
        error: function () {
            showToast("Could not update the picture.", "error");
        }
    });
});

$(document).on("click", ".btn-add-quantity", function (e) {
    e.stopPropagation();

    var productId = $(this).data("id");
    var quantity = $(this).closest(".quantity-control").find(".quantity-input").val();

    if (!quantity || Number(quantity) < 1) {
        showToast("Enter a quantity greater than zero.", "warning");
        return;
    }

    if (!confirm("Do you want to add " + quantity + " items?")) {
        return;
    }

    // Use the stock endpoint so each increase is recorded in stock history.
    $.post("php/api/add_quantity.php", {
        id: productId,
        quantity: quantity
    }, function (response) {
        if (response.status === "success") {
            loadCards();
            showToast(response.message || "Quantity added successfully.", "success");
        } else {
            showToast(response.message || "Could not add quantity.", "error");
        }
    }, "json").fail(function (xhr) {
        var message = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : "Could not add quantity.";
        showToast(message, "error");
    });
});

$(document).on("click", ".btn-remove-quantity", function (e) {
    e.stopPropagation();

    var productId = $(this).data("id");
    var quantity = $(this).closest(".quantity-control").find(".quantity-input").val();

    if (!quantity || Number(quantity) < 1) {
        showToast("Enter a quantity greater than zero.", "warning");
        return;
    }

    if (!confirm("Do you want to remove " + quantity + " items?")) {
        return;
    }

    // Use the stock endpoint so each decrease is recorded in stock history.
    $.post("php/api/remove_quantity.php", {
        id: productId,
        quantity: quantity
    }, function (response) {
        if (response.status === "success") {
            loadCards();
            showToast(response.message || "Quantity removed successfully.", "success");
        } else {
            showToast(response.message || "Could not remove quantity.", "error");
        }
    }, "json").fail(function (xhr) {
        var message = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : "Could not remove quantity.";
        showToast(message, "error");
    });
});

$(document).on("click", ".btn-delete", function (e) {
    e.stopPropagation();
    var productId = $(this).data("id");

    if (!confirm("Permanently delete this product? This cannot be undone.")) {
        return;
    }

    $.post("php/api/delete_product.php", { id: productId }, function (response) {
        if (response.status === "success") {
            loadCards();
            showToast(response.message || "Product deleted.", "success");
        } else {
            showToast(response.message || "Could not delete the product.", "error");
        }
    }, "json").fail(function (xhr) {
        var message = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : "Could not delete the product.";
        showToast(message, "error");
    });
});

$(".search-box input").on("input", function () {
    var search = $(this).val().toLowerCase();

    $(".product-card").each(function () {
        var text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(search) !== -1);
    });
});
