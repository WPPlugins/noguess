(function () {
	var config = window.noguessAdmin || {};
	var statsContainer = document.querySelector('[data-try-on-stats]');
	var statsError = document.querySelector('[data-try-on-stats-error]');
	var tableBody = document.querySelector('[data-try-ons-body]');
	var emptyState = document.querySelector('[data-try-ons-empty]');
	var table = document.querySelector('[data-try-ons-table]');
	var summary = document.querySelector('[data-try-ons-summary]');
	var errorBanner = document.querySelector('[data-try-ons-error]');
	var errorMessage = document.querySelector('[data-try-ons-error-message]');
	var filters = document.querySelector('[data-try-on-filters]');
	var statusFilter = document.querySelector('[data-filter-status]');
	var rateFilter = document.querySelector('[data-filter-rate]');
	var actionFilter = document.querySelector('[data-filter-action]');
	var fromFilter = document.querySelector('[data-filter-from]');
	var toFilter = document.querySelector('[data-filter-to]');
	var clearFilters = document.querySelector('[data-clear-filters]');

	var safeAppUrl = function (value) {
		if (typeof value !== 'string' || value === '') {
			return null;
		}
		try {
			var url = new URL(value, window.location.origin);
			if (url.protocol !== 'https:' && url.protocol !== 'http:') {
				return null;
			}
			if (url.username || url.password) {
				return null;
			}
			var apiOrigin = config.apiOrigin ? new URL(config.apiOrigin).origin : '';
			return url.origin === window.location.origin || url.origin === apiOrigin ? url.toString() : null;
		} catch (error) {
			return null;
		}
	};
	var requestJson = function (url) {
		return fetch(url, {
			cache: 'no-store',
			credentials: 'same-origin',
			headers: { Accept: 'application/json', 'X-WP-Nonce': config.nonce || '' },
		}).then(function (response) {
			return response.json().catch(function () { return {}; }).then(function (payload) {
				if (!response.ok) {
					var error = new Error('Request failed');
					error.status = response.status;
					error.payload = payload;
					throw error;
				}
				return payload;
			});
		});
	};

	var formatDate = function (value) {
		if (!value) { return '—'; }
		var date = new Date(value);
		return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
	};
	var formatNumber = function (value) { return new Intl.NumberFormat().format(Number(value) || 0); };
	var formatRelativeDate = function (value) {
		if (!value) { return 'N/A'; }
		var date = new Date(value);
		if (Number.isNaN(date.getTime())) { return 'N/A'; }
		var seconds = Math.round((date.getTime() - Date.now()) / 1000);
		var units = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60], ['second', 1]];
		var match = units.find(function (unit) { return Math.abs(seconds) >= unit[1]; }) || units[units.length - 1];
		return new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' }).format(Math.round(seconds / match[1]), match[0]);
	};
	var renderChart = function (name, values) {
		var line = document.querySelector('[data-stat-chart-line="' + name + '"]');
		var area = document.querySelector('[data-stat-chart-area="' + name + '"]');
		var counts = Array.isArray(values) ? values.map(function (value) { return Math.max(0, Number(value) || 0); }) : [];
		if (!line || !area || counts.length === 0) { return; }
		var chartHeight = 24;
		var verticalPadding = 2;
		var maximum = Math.max.apply(null, counts.concat([1]));
		var points = counts.map(function (value, index) {
			var x = counts.length === 1 ? 50 : (index / (counts.length - 1)) * 100;
			var y = chartHeight - verticalPadding - ((value / maximum) * (chartHeight - (verticalPadding * 2)));
			return x.toFixed(2) + ',' + y.toFixed(2);
		}).join(' ');
		line.setAttribute('points', points);
		area.setAttribute('points', '0,' + chartHeight + ' ' + points + ' 100,' + chartHeight);
	};
	var renderStats = function (stats) {
		var likes = Number(stats.ratings && stats.ratings.likes) || 0;
		var dislikes = Number(stats.ratings && stats.ratings.dislikes) || 0;
		var positivePercentage = Number(stats.ratings && stats.ratings.positive_percentage) || 0;
		document.querySelector('[data-stat-try-ons]').textContent = formatNumber(stats.try_ons && stats.try_ons.value);
		document.querySelector('[data-stat-try-ons-description]').textContent = (stats.try_ons && stats.try_ons.description) || 'Total generations';
		document.querySelector('[data-stat-downloads]').textContent = formatNumber(stats.downloads && stats.downloads.value);
		document.querySelector('[data-stat-downloads-description]').textContent = (stats.downloads && stats.downloads.description) || 'Total downloads';
		document.querySelector('[data-stat-ratings]').textContent = formatNumber(likes) + ' / ' + formatNumber(dislikes);
		document.querySelector('[data-stat-ratings-description]').textContent = positivePercentage + '% Positive Rating';
		document.querySelector('[data-stat-ratings-card]').classList.toggle('is-negative', positivePercentage <= 50);
		document.querySelector('[data-stat-last-try-on]').textContent = formatRelativeDate(stats.last_try_on && stats.last_try_on.created_at);
		renderChart('try_ons', stats.try_ons && stats.try_ons.chart);
		renderChart('downloads', stats.downloads && stats.downloads.chart);
		renderChart('ratings', stats.ratings && stats.ratings.chart);
		renderChart('last_try_on', stats.last_try_on && stats.last_try_on.chart);
		statsContainer.setAttribute('aria-busy', 'false');
	};
	var createRow = function (tryOn) {
		var row = document.createElement('tr');
		var primary = document.createElement('td');
		var wrap = document.createElement('div');
		wrap.className = 'try-on-primary';
		var thumbs = document.createElement('div');
		thumbs.className = 'try-on-thumbnails';
		[[tryOn.images && tryOn.images.location_url, 'Shopper photo'], [tryOn.images && tryOn.images.product_url, 'Product photo'], [tryOn.images && tryOn.images.result_url, 'Try-on result']].forEach(function (item) {
			var imageUrl = safeAppUrl(item[0]);
			if (imageUrl) {
				var image = document.createElement('img');
				image.className = 'try-on-thumbnail';
				image.src = imageUrl;
				image.alt = item[1];
				thumbs.append(image);
			}
		});
		if (!thumbs.childNodes.length) {
			var expired = document.createElement('span');
			expired.className = 'try-on-expired-label';
			expired.textContent = tryOn.images && tryOn.images.expired ? 'Images expired' : 'No images';
			thumbs.append(expired);
		}
		var link = document.createElement('a');
		link.href = config.tryOnsPageUrl + '&try_on=' + encodeURIComponent(tryOn.id);
		link.textContent = (tryOn.product && tryOn.product.title) || ('Try-on ' + String(tryOn.id).slice(0, 8));
		wrap.append(thumbs, link);
		primary.append(wrap);
		var status = document.createElement('td');
		status.textContent = (tryOn.status && tryOn.status.label) || 'Unknown';
		var actions = document.createElement('td');
		actions.textContent = Array.isArray(tryOn.actions) && tryOn.actions.length ? tryOn.actions.map(function (action) { return action.symbol; }).join(' ') : '—';
		var duration = document.createElement('td');
		duration.textContent = Number.isFinite(Number(tryOn.duration_seconds)) ? Number(tryOn.duration_seconds).toFixed(0) + ' s' : '—';
		var created = document.createElement('td');
		created.textContent = formatDate(tryOn.created_at);
		row.append(primary, status, actions, duration, created);
		return row;
	};
	var renderPage = function (payload) {
		var records = Array.isArray(payload.data) ? payload.data : [];
		tableBody.replaceChildren.apply(tableBody, records.map(createRow));
		emptyState.hidden = records.length !== 0;
		table.hidden = records.length === 0;
		summary.textContent = records.length === 1 ? 'Showing 1 try-on' : 'Showing ' + records.length + ' try-ons';
	};
	var loadPage = function (url) {
		errorBanner.hidden = true;
		summary.textContent = 'Loading try-ons…';
		return requestJson(url).then(renderPage).catch(function (error) {
			errorMessage.textContent = error.status === 401 || error.status === 403 ? 'Reconnect NoGuess and try again.' : 'Try-ons could not be loaded. Please try again.';
			errorBanner.hidden = false;
			summary.textContent = 'Try-ons unavailable';
		});
	};
	var filterUrl = function () {
		var url = new URL(config.tryOnsUrl, window.location.origin);
		var values = {
			status: statusFilter.value !== 'all' ? statusFilter.value : '',
			rate: rateFilter.value !== 'all' ? rateFilter.value : '',
			action: actionFilter.value !== 'all' ? actionFilter.value : '',
			created_from: fromFilter.value,
			created_to: toFilter.value,
		};
		Object.keys(values).forEach(function (name) {
			if (values[name]) { url.searchParams.set(name, values[name]); }
		});
		return url.toString();
	};
	if (filters) {
		filters.addEventListener('submit', function (event) {
			event.preventDefault();
			void loadPage(filterUrl());
		});
	}
	if (clearFilters) {
		clearFilters.addEventListener('click', function () {
			statusFilter.value = 'all';
			rateFilter.value = 'all';
			actionFilter.value = 'all';
			fromFilter.value = '';
			toFilter.value = '';
			void loadPage(config.tryOnsUrl);
		});
	}
	if (config.tryOnStatsUrl) {
		requestJson(config.tryOnStatsUrl).then(function (payload) { renderStats(payload.data || {}); }).catch(function () {
			statsError.hidden = false;
			statsContainer.setAttribute('aria-busy', 'false');
		});
	}
	if (config.tryOnsUrl) {
		void loadPage(config.tryOnsUrl);
	}
})();
