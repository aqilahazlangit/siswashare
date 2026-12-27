/* ---------- Map setup (UMPSA Pekan) ---------- */

const home = [3.541, 103.43];
const map = L.map("map").setView(home, 16);

const tiles = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap contributors"
}).addTo(map);

// Tell the user if the map cannot load
tiles.on("tileerror", function () {
    setText("form-error", "The map could not load. You can still send your request.");
});


/* ---------- Pins ---------- */

function pin(colour) {
    return L.divIcon({
        className: "",
        html: '<div class="pin ' + colour + '"></div>',
        iconSize: [26, 26],
        iconAnchor: [13, 31]
    });
}

// A blue pin with a name for every open collection point
points.forEach(function (point) {
    const label = document.createElement("span");
    label.textContent = point.name;

    L.marker([point.latitude, point.longitude], { icon: pin("blue") })
        .bindTooltip(label, { permanent: true, direction: "bottom" })
        .addTo(map);
});


/* ---------- Show the chosen item ---------- */

let chosen = null;

function setText(id, text) {
    document.getElementById(id).textContent = text;
}

function showItem() {
    const select = document.getElementById("item_id");
    const option = select.options[select.selectedIndex];
    const nothingChosen = !option.value;

    if (chosen) {
        chosen.remove();
        chosen = null;
    }

    document.getElementById("preview").classList.toggle("d-none", nothingChosen);
    document.getElementById("banner").classList.toggle("d-none", nothingChosen);
    document.getElementById("legend-chosen").classList.toggle("d-none", nothingChosen);

    if (nothingChosen) {
        return;
    }

    const item = option.dataset;

    ["icon", "name", "description", "condition", "expiry", "place", "owner"].forEach(function (key) {
        setText(key, item[key]);
    });

    document.getElementById("expiry-row").classList.toggle("d-none", !item.expiry);
    setText("banner", "📍 Collection point: " + item.place + " (" + item.campus + " campus)");

    chosen = L.marker([item.lat, item.lng], { icon: pin("green"), zIndexOffset: 1000 }).addTo(map);
    map.setView([item.lat, item.lng], 17);
}


/* ---------- Map tools ---------- */

function searchPoint() {
    const text = document.getElementById("search").value.trim().toLowerCase();

    const found = points.find(function (point) {
        return text.length > 2 && point.name.toLowerCase().includes(text);
    });

    if (found) {
        map.setView([found.latitude, found.longitude], 18);
    }
}

function recenter() {
    map.setView(home, 16);
}


/* ---------- Check the form before sending ---------- */

function checkRequest() {
    const item = document.getElementById("item_id").value;
    const message = document.getElementById("message").value.trim();
    let error = "";

    if (!item) {
        error = "Choose an item from the list.";
    } else if (message.length < 5 || message.length > 255) {
        error = "Your message must be 5 to 255 characters.";
    }

    setText("form-error", error);
    return error === "";
}


showItem();