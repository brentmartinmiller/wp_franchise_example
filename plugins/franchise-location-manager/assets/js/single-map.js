/**
 * Franchise Location Manager — Single Location Map
 *
 * Renders a Leaflet map centered on the location's coordinates.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('flm-single-location-map');
    if (!el) return;

    var lat = parseFloat(el.dataset.lat);
    var lng = parseFloat(el.dataset.lng);
    var title = el.dataset.title || '';

    if (isNaN(lat) || isNaN(lng)) return;

    var map = L.map('flm-single-location-map').setView([lat, lng], 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
      maxZoom: 19,
    }).addTo(map);

    L.marker([lat, lng]).addTo(map).bindPopup(title).openPopup();
  });
})();
