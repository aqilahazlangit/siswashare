function setFieldError(fieldId, message) {
    var field = document.getElementById(fieldId);
    var errEl = document.getElementById(fieldId + "-error");
    if (errEl) {
        errEl.textContent = message;
    }
    if (field) {
        if (message !== "") {
            field.classList.add("is-invalid");
        } else {
            field.classList.remove("is-invalid");
        }
    }
}

function checkItemForm() {
    var valid = true;

    var name     = document.getElementById("name").value.trim();
    var category = document.getElementById("category_id");
    var cond     = document.getElementById("item_condition").value;
    var point    = document.getElementById("collection_point_id").value;
    var expiry   = document.getElementById("expiry_date").value;
    var desc     = document.getElementById("description").value.trim();
    var formEl   = document.getElementById("item-form");
    var origExp  = formEl ? (formEl.dataset.originalExpiry || "") : "";

    setFieldError("name", "");
    setFieldError("category_id", "");
    setFieldError("item_condition", "");
    setFieldError("collection_point_id", "");
    setFieldError("expiry_date", "");
    setFieldError("description", "");

    if (name.length < 3 || name.length > 100) {
        setFieldError("name", "Item name must be 3 to 100 characters.");
        valid = false;
    }

    if (category.value === "") {
        setFieldError("category_id", "Select a category.");
        valid = false;
    }

    if (cond === "") {
        setFieldError("item_condition", "Select an item condition.");
        valid = false;
    }

    if (point === "") {
        setFieldError("collection_point_id", "Select a collection point.");
        valid = false;
    }

    if (desc.length < 5 || desc.length > 1000) {
        setFieldError("description", "Description must be 5 to 1000 characters.");
        valid = false;
    }

    var selectedCat = category.options[category.selectedIndex];
    var catName = selectedCat ? (selectedCat.dataset.name || "") : "";

    if (catName.toLowerCase() === "dry food" && expiry === "") {
        setFieldError("expiry_date", "Expiry date is required for Dry food items.");
        valid = false;
    } else if (expiry !== "" && expiry !== origExp) {
        var now = new Date();
        var today = now.getFullYear() + "-"
            + String(now.getMonth() + 1).padStart(2, "0") + "-"
            + String(now.getDate()).padStart(2, "0");
        if (expiry < today) {
            setFieldError("expiry_date", "Expiry date cannot be in the past.");
            valid = false;
        }
    }

    return valid;
}

document.addEventListener("DOMContentLoaded", function () {
    var pointSelect = document.getElementById("collection_point_id");
    var mapEl       = document.getElementById("item-map");
    var addrEl      = document.getElementById("map-address");
    var errEl       = document.getElementById("map-error");

    if (!pointSelect || !mapEl) return;

    var map = null;
    var marker = null;

    if (typeof L === "undefined") {
        errEl.classList.remove("d-none");
    } else {
        try {
            map = L.map("item-map").setView([3.5415, 103.4300], 15);
            var tiles = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: "&copy; OpenStreetMap contributors"
            });
            tiles.on("tileerror", function () {
                errEl.classList.remove("d-none");
            });
            tiles.addTo(map);
        } catch (e) {
            errEl.classList.remove("d-none");
            map = null;
        }
    }

    function updatePreview() {
        var opt = pointSelect.options[pointSelect.selectedIndex];
        if (!opt || !opt.value) {
            addrEl.textContent = "Select a collection point to preview its map pin.";
            return;
        }

        var lat  = parseFloat(opt.dataset.lat);
        var lng  = parseFloat(opt.dataset.lng);
        var name = opt.dataset.name || "";
        var addr = opt.dataset.address || "";
        addrEl.textContent = addr;

        if (map && !isNaN(lat) && !isNaN(lng)) {
            var popupContent = document.createElement("span");
            popupContent.textContent = name + " - " + addr;

            map.setView([lat, lng], 16);
            if (marker) {
                marker.setLatLng([lat, lng]).bindPopup(popupContent).openPopup();
            } else {
                marker = L.marker([lat, lng]).addTo(map).bindPopup(popupContent).openPopup();
            }
        }
    }

    pointSelect.addEventListener("change", updatePreview);
    updatePreview();
});