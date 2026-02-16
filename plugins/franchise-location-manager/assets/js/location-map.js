/**
 * Franchise Location Manager — Leaflet Map
 *
 * Reads map configs from window.flmMaps and renders each one.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var maps = window.flmMaps || [];

    maps.forEach(function (config) {
      initMap(config);
    });
  });

  function initMap(config) {
    var container = document.getElementById(config.mapId);
    if (!container) {
      return;
    }

    // Initialize Leaflet map with a sensible default view (US center).
    var map = L.map(config.mapId).setView([39.8283, -98.5795], 4);

    // OpenStreetMap tiles (free, no API key).
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
      maxZoom: 19,
    }).addTo(map);

    // Build fetch URL.
    var url = new URL(config.apiUrl);
    if (config.params) {
      Object.keys(config.params).forEach(function (key) {
        if (config.params[key]) {
          url.searchParams.set(key, config.params[key]);
        }
      });
    }

    // Fetch locations from the REST API.
    fetch(url.toString(), {
      headers: {
        'X-WP-Nonce': config.nonce,
      },
    })
      .then(function (response) {
        if (!response.ok) {
          throw new Error('API request failed: ' + response.status);
        }
        return response.json();
      })
      .then(function (data) {
        var locations = data.locations || [];
        if (!locations.length) {
          container.innerHTML =
            '<p class="flm-no-results">No locations found.</p>';
          return;
        }

        var bounds = [];

        locations.forEach(function (loc) {
          if (!loc.latitude || !loc.longitude) {
            return;
          }

          var latlng = [loc.latitude, loc.longitude];
          bounds.push(latlng);

          var popupHtml =
            '<div class="flm-popup">' +
            '<h3><a href="' + escHtml(loc.permalink) + '">' + escHtml(loc.title) + '</a></h3>';

          if (loc.address) {
            popupHtml +=
              '<p class="flm-popup-address">' +
              escHtml(loc.address) +
              (loc.city ? ', ' + escHtml(loc.city) : '') +
              (loc.state ? ', ' + escHtml(loc.state) : '') +
              (loc.zip ? ' ' + escHtml(loc.zip) : '') +
              '</p>';
          }

          if (loc.phone) {
            popupHtml +=
              '<p class="flm-popup-phone"><strong>Phone:</strong> ' +
              escHtml(loc.phone) +
              '</p>';
          }

          if (loc.distance !== undefined) {
            popupHtml +=
              '<p class="flm-popup-distance"><em>' +
              loc.distance +
              ' miles away</em></p>';
          }

          popupHtml += '</div>';

          L.marker(latlng).addTo(map).bindPopup(popupHtml);
        });

        // Fit map to show all markers.
        if (bounds.length) {
          map.fitBounds(bounds, { padding: [40, 40] });
        }
      })
      .catch(function (err) {
        console.error('FLM Map Error:', err);
        container.innerHTML =
          '<p class="flm-error">Unable to load locations.</p>';
      });
  }

  /**
   * Minimal HTML escaping for popup content.
   */
  function escHtml(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
  }
})();
