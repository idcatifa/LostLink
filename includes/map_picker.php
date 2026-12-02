<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div style="margin:20px 0">
    <h3>Choose item location on map</h3>

    <div id="lostlink-map"
         style="height:300px;width:100%;border-radius:12px">
    </div>

    <button type="button" id="locateLostLink">
        Use my current location
    </button>

    <p id="mapCoordinates">Click the map to place a pin.</p>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const form = document.querySelector("#location")?.closest("form");
    const mapElement = document.getElementById("lostlink-map");

    if (!form || !mapElement || typeof L === "undefined") return;

    ["latitude", "longitude"].forEach(name => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = name;
        form.appendChild(input);
    });

    const latInput = form.querySelector('[name="latitude"]');
    const lngInput = form.querySelector('[name="longitude"]');

    const map = L.map(mapElement).setView([24.8949, 91.8687], 14);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "© OpenStreetMap"
    }).addTo(map);

    let marker;

    function selectLocation(lat, lng) {
        latInput.value = lat;
        lngInput.value = lng;

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }

        document.getElementById("mapCoordinates").textContent =
            "Selected: " + lat.toFixed(5) + ", " + lng.toFixed(5);
    }

    map.on("click", function (e) {
        selectLocation(e.latlng.lat, e.latlng.lng);
    });

    document.getElementById("locateLostLink").onclick = function () {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 17);
                selectLocation(lat, lng);
            },
            function () {
                alert("Location unavailable. Please select a pin manually.");
            }
        );
    };

    setTimeout(() => map.invalidateSize(), 300);
});
</script>