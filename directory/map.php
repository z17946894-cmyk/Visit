<?php
include "../config/koneksi.php";
include "../includes/header.php";
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<style>
/* ============================================ */
/* MAP PAGE STYLES */
/* ============================================ */
* { box-sizing: border-box; }

.map-page {
    display: flex;
    flex-direction: column;
}

/* PAGE HEADER */
.map-page .page-header {
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e8e8e8;
    position: relative;
    text-align: left;
    padding-left: 0;
    margin-left: -810px;
}

.map-page .page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 60px;
    height: 2px;
    background-color: #000000;
}

.map-page .page-header h2 {
    font-size: 2rem;
    font-weight: 700;
    color: #000000;
    margin: 0;
    letter-spacing: -0.5px;
}

.map-page .page-header .subtitle {
    color: #666666;
    font-size: 1rem;
    margin-top: 0.5rem;
    margin-bottom: 0;
}

/* INFO BAR */
.map-page .map-info {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
    padding: 0.75rem 1rem;
    background: #f8f8f8;
    border-radius: 0.5rem;
    border: 1px solid #e8e8e8;
    font-size: 0.9rem;
    color: #666666;
}

.map-page .map-info .info-item strong {
    color: #000000;
}

/* FILTER BAR */
.map-page .filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.map-page .filter-bar .btn-filter {
    display: inline-block;
    padding: 0.35rem 0.9rem;
    border-radius: 2rem;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.2s ease;
    border: 1px solid #000000;
    cursor: pointer;
    background: #ffffff;
    color: #000000;
}

.map-page .filter-bar .btn-filter:hover,
.map-page .filter-bar .btn-filter.active {
    background-color: #000000;
    color: #ffffff;
}

/* MAP CONTAINER */
.map-page .map-outer {
    position: relative;
    border-radius: 0.75rem;
    overflow: hidden;
    border: 1px solid #e8e8e8;
    box-shadow: 0 4px 24px rgba(0,0,0,0.10);
}

#map {
    height: 620px;
    width: 100%;
    z-index: 1;
}

/* ZOOM CONTROLS CUSTOM */
.leaflet-control-zoom {
    border: none !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15) !important;
    border-radius: 0.5rem !important;
    overflow: hidden;
}

.leaflet-control-zoom a {
    background: #000000 !important;
    color: #ffffff !important;
    border: none !important;
    font-size: 1.1rem !important;
    line-height: 30px !important;
    width: 32px !important;
    height: 32px !important;
    transition: background 0.2s ease !important;
}

.leaflet-control-zoom a:hover {
    background: #333333 !important;
    color: #ffffff !important;
}

/* SEARCH BOX */
.map-page .map-search {
    position: absolute;
    top: 12px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 999;
    width: 340px;
    max-width: 90%;
}

.map-page .map-search input {
    width: 100%;
    padding: 0.6rem 1rem 0.6rem 2.5rem;
    border-radius: 2rem;
    border: none;
    box-shadow: 0 2px 12px rgba(0,0,0,0.18);
    font-size: 0.9rem;
    outline: none;
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23999' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.099zm-5.242 1.156a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z'/%3E%3C/svg%3E") no-repeat 0.75rem center;
}

/* POPUP CUSTOM */
.leaflet-popup-content-wrapper {
    border-radius: 0.6rem !important;
    border: 1px solid #e8e8e8 !important;
    box-shadow: 0 4px 20px rgba(0,0,0,0.12) !important;
    padding: 0 !important;
    overflow: hidden;
}

.leaflet-popup-content {
    margin: 0 !important;
    padding: 0 !important;
    width: 240px !important;
}

.map-popup {
    padding: 1rem;
}

.map-popup .popup-category {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    background-color: #000000;
    color: #ffffff;
    border-radius: 0.2rem;
    font-size: 0.72rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}

.map-popup .popup-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: #000000;
    margin-bottom: 0.35rem;
    line-height: 1.3;
}

.map-popup .popup-address {
    font-size: 0.82rem;
    color: #888888;
    margin-bottom: 0.75rem;
    line-height: 1.4;
}

.map-popup .popup-btn {
    display: block;
    padding: 0.4rem 0.75rem;
    background-color: #000000;
    color: #ffffff !important;
    text-decoration: none;
    border-radius: 0.25rem;
    font-size: 0.82rem;
    font-weight: 600;
    text-align: center;
    transition: background 0.2s ease;
}

.map-popup .popup-btn:hover {
    background-color: #333333;
}

.leaflet-popup-tip-container {
    display: none;
}

/* LEGEND */
.map-legend {
    position: absolute;
    bottom: 30px;
    right: 10px;
    z-index: 999;
    background: #ffffff;
    border: 1px solid #e8e8e8;
    border-radius: 0.5rem;
    padding: 0.75rem 1rem;
    font-size: 0.82rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    min-width: 140px;
}

.map-legend .legend-title {
    font-weight: 700;
    color: #000000;
    margin-bottom: 0.5rem;
    font-size: 0.85rem;
}

.map-legend .legend-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #555555;
    margin-bottom: 0.3rem;
}

.map-legend .legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* RESPONSIVE */
@media (max-width: 767.98px) {
    .map-page .page-header {
        margin-left: -950px;
    }

    .map-page .page-header h2 {
        font-size: 1.5rem;
    }

    #map {
        height: 450px;
    }

    .map-legend {
        display: none;
    }

    .map-page .map-search {
        width: 260px;
    }
}

@media (max-width: 480px) {
    #map {
        height: 350px;
    }
}
</style>

<!-- MAP PAGE -->
<div class="container mt-3 map-page">

    <div class="page-header">
        <h2>Peta Bisnis Batam</h2>
        <p class="subtitle">Temukan lokasi bisnis dan usaha lokal di Kota Batam</p>
    </div>

    <?php
    $data = mysqli_query($conn,"
        SELECT business_directory.*, business_categories.nama_kategori
        FROM business_directory
        LEFT JOIN business_categories ON business_directory.kategori_id = business_categories.id
        WHERE business_directory.latitude IS NOT NULL
        AND business_directory.longitude IS NOT NULL
        ORDER BY business_categories.nama_kategori ASC
    ");
    $total = mysqli_num_rows($data);

    // Ambil semua kategori untuk filter
    $kategori_list = mysqli_query($conn,"
        SELECT DISTINCT business_categories.id, business_categories.nama_kategori
        FROM business_directory
        JOIN business_categories ON business_directory.kategori_id = business_categories.id
        WHERE business_directory.latitude IS NOT NULL
        AND business_directory.longitude IS NOT NULL
    ");
    ?>

    <!-- Info Bar -->
    <div class="map-info">
        <div class="info-item">📍 <strong><?php echo $total; ?></strong> bisnis tersedia di peta</div>
        <div class="info-item">🖱️ Klik marker untuk detail bisnis</div>
        <div class="info-item">🔍 Scroll / pinch untuk zoom</div>
    </div>

    <!-- Filter Kategori -->
    <div class="filter-bar">
        <button class="btn-filter active" onclick="filterMarkers('all')">Semua</button>
        <?php while($kat = mysqli_fetch_array($kategori_list)): ?>
        <button class="btn-filter" onclick="filterMarkers('<?php echo htmlspecialchars($kat['nama_kategori']); ?>')">
            <?php echo htmlspecialchars($kat['nama_kategori']); ?>
        </button>
        <?php endwhile; ?>
    </div>

    <!-- Map -->
    <div class="map-outer">

        <!-- Search -->
        <div class="map-search">
            <input type="text" id="searchInput" placeholder="🔍  Cari nama bisnis..." oninput="searchMarker(this.value)">
        </div>

        <div id="map"></div>

        <!-- Legend -->
        <div class="map-legend">
            <div class="legend-title">📌 Keterangan</div>
            <div class="legend-item"><div class="legend-dot" style="background:#2563eb"></div> Supplier</div>
            <div class="legend-item"><div class="legend-dot" style="background:#16a34a"></div> Services</div>
            <div class="legend-item"><div class="legend-dot" style="background:#dc2626"></div> Food & Beverage</div>
            <div class="legend-item"><div class="legend-dot" style="background:#9333ea"></div> Health & Clinic</div>
            <div class="legend-item"><div class="legend-dot" style="background:#ea580c"></div> Entertainment</div>
            <div class="legend-item"><div class="legend-dot" style="background:#0891b2"></div> Lainnya</div>
        </div>

    </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// Init map
var map = L.map('map', {
    center: [1.1300, 104.0530],
    zoom: 12,
    zoomControl: true,
    scrollWheelZoom: true,
    doubleClickZoom: true,
    touchZoom: true,
});

// Tile layer
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
}).addTo(map);

// Warna per kategori
var categoryColors = {
    'Supplier'       : '#2563eb',
    'Services'       : '#16a34a',
    'Food & Beverage': '#dc2626',
    'Health & Clinic': '#9333ea',
    'Entertainment'  : '#ea580c',
    'default'        : '#0891b2'
};

function getColor(kategori) {
    return categoryColors[kategori] || categoryColors['default'];
}

function makeIcon(color) {
    var svg = `<svg xmlns="http://www.w3.org/2000/svg" width="28" height="38" viewBox="0 0 28 38">
        <path d="M14 0C6.27 0 0 6.27 0 14c0 9.33 14 24 14 24S28 23.33 28 14C28 6.27 21.73 0 14 0z" fill="${color}"/>
        <circle cx="14" cy="14" r="6" fill="white"/>
    </svg>`;
    return L.divIcon({
        html: svg,
        className: '',
        iconSize: [28, 38],
        iconAnchor: [14, 38],
        popupAnchor: [0, -38]
    });
}

// Data marker dari PHP
var markersData = [];
var markerLayers = [];

<?php
$data = mysqli_query($conn,"
    SELECT business_directory.*, business_categories.nama_kategori
    FROM business_directory
    LEFT JOIN business_categories ON business_directory.kategori_id = business_categories.id
    WHERE business_directory.latitude IS NOT NULL
    AND business_directory.longitude IS NOT NULL
");

while($row = mysqli_fetch_array($data)) {
    $nama     = addslashes(htmlspecialchars($row['nama_bisnis']));
    $kategori = addslashes(htmlspecialchars($row['nama_kategori'] ?? 'Lainnya'));
    $alamat   = addslashes(htmlspecialchars($row['alamat'] ?? ''));
    $id       = intval($row['id']);
    $lat      = floatval($row['latitude']);
    $lng      = floatval($row['longitude']);
?>
markersData.push({
    lat      : <?php echo $lat; ?>,
    lng      : <?php echo $lng; ?>,
    nama     : "<?php echo $nama; ?>",
    kategori : "<?php echo $kategori; ?>",
    alamat   : "<?php echo $alamat; ?>",
    id       : <?php echo $id; ?>
});
<?php } ?>

// Render semua marker
function renderMarkers(data) {
    markerLayers.forEach(function(m) { map.removeLayer(m); });
    markerLayers = [];

    data.forEach(function(d) {
        var color  = getColor(d.kategori);
        var icon   = makeIcon(color);
        var marker = L.marker([d.lat, d.lng], {icon: icon}).addTo(map);

        var popup = `
            <div class="map-popup">
                <div class="popup-category">${d.kategori}</div>
                <div class="popup-name">${d.nama}</div>
                ${d.alamat ? `<div class="popup-address">📍 ${d.alamat}</div>` : ''}
                <a href="detail.php?id=${d.id}" class="popup-btn">Lihat Detail →</a>
            </div>`;

        marker.bindPopup(popup, { maxWidth: 260 });
        marker._kategori = d.kategori;
        marker._nama     = d.nama.toLowerCase();
        markerLayers.push(marker);
    });
}

renderMarkers(markersData);

// Filter by kategori
function filterMarkers(kategori) {
    document.querySelectorAll('.btn-filter').forEach(function(btn) {
        btn.classList.remove('active');
        if (btn.textContent.trim() === kategori || (kategori === 'all' && btn.textContent.trim() === 'Semua')) {
            btn.classList.add('active');
        }
    });

    if (kategori === 'all') {
        renderMarkers(markersData);
    } else {
        var filtered = markersData.filter(function(d) {
            return d.kategori === kategori;
        });
        renderMarkers(filtered);
    }
}

// Search marker
function searchMarker(keyword) {
    keyword = keyword.toLowerCase().trim();
    if (keyword === '') {
        renderMarkers(markersData);
        return;
    }
    var filtered = markersData.filter(function(d) {
        return d.nama.toLowerCase().includes(keyword);
    });
    renderMarkers(filtered);

    // Zoom ke hasil pertama
    if (filtered.length === 1) {
        map.setView([filtered[0].lat, filtered[0].lng], 16);
        markerLayers[0].openPopup();
    }
}

// Locate me button
L.control.locate = function(opts) {
    var control = L.Control.extend({
        options: { position: 'topleft' },
        onAdd: function() {
            var btn = L.DomUtil.create('button', '');
            btn.innerHTML = '📍';
            btn.title = 'Lokasi Saya';
            btn.style.cssText = 'width:32px;height:32px;background:#000;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:14px;margin-top:5px;display:block;';
            L.DomEvent.on(btn, 'click', function() {
                map.locate({ setView: true, maxZoom: 16 });
            });
            return btn;
        }
    });
    return new control(opts);
};
L.control.locate().addTo(map);

map.on('locationfound', function(e) {
    L.circleMarker(e.latlng, {
        radius: 10,
        color: '#000',
        fillColor: '#000',
        fillOpacity: 0.5
    }).addTo(map).bindPopup('📍 Lokasi Anda').openPopup();
});
</script>

<?php include "../includes/footer.php"; ?>