(function () {
	'use strict';
	const config = window.LUP_VISIBILITY_BOOKING;
	if (!config) { return; }
	const input = document.querySelector('[name="room_view"]');
	const cost = document.getElementById('lup-visibility-cost');
	const mapEl = document.getElementById('lup-visibility-map');
	if (!input || !cost) { return; }

	// The estimate must work even when the map cannot be loaded.
	let circle;
	function update() {
		const km = Number(input.value.replace(',', '.'));
		if (!Number.isFinite(km) || km < 0.01 || km > 42000) {
			cost.textContent = '–';
			return;
		}
		const credits = Math.ceil(Math.max(0, km - config.view) * config.creditsPerKm);
		cost.textContent = km.toFixed(3) + ' km — ' + credits + ' Credits';
		if (circle && Math.abs(circle.getRadius() - km * 1000) > 0.001) {
			circle.setRadius(km * 1000);
		}
	}
	input.addEventListener('input', update);
	update();

	function init(attempt) {
		if (!mapEl) { return; }
		if (!window.google || !window.google.maps || !window.google.maps.Map) {
			if (attempt < 100) { setTimeout(() => init(attempt + 1), 100); }
			else { mapEl.hidden = true; }
			return;
		}
		const center = {lat: config.lat, lng: config.lng};
		const zoom = Math.max(4, Math.min(16, Math.round(14 - Math.log10(Math.max(config.view, 0.01)))));
		const map = new google.maps.Map(mapEl, {center, zoom, mapTypeId: google.maps.MapTypeId.HYBRID});
		new google.maps.Marker({map, position: center});
		circle = new google.maps.Circle({
			map, center, radius: config.view * 1000, editable: true, draggable: false,
			strokeColor: '#9b1d2b', strokeOpacity: 0.9, strokeWeight: 2,
			fillColor: '#7d101c', fillOpacity: 0.22
		});
		circle.addListener('radius_changed', () => {
			input.value = (circle.getRadius() / 1000).toFixed(3);
			update();
		});
		update();
	}
	init(0);
})();
