(function () {
	var config = window.noguessAdmin || {};
	var loading = document.querySelector('[data-try-on-loading]');
	var content = document.querySelector('[data-try-on-content]');
	var errorBanner = document.querySelector('[data-try-on-error]');
	var errorMessage = document.querySelector('[data-try-on-error-message]');
	var imagesExpired = document.querySelector('[data-images-expired]');
	var imageGallery = document.querySelector('[data-image-gallery]');
	var parseHttpUrl = function (value) {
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
			return url;
		} catch (error) {
			return null;
		}
	};
	var safeAppUrl = function (value) {
		var url = parseHttpUrl(value);
		if (!url) {
			return null;
		}
		var apiOrigin = '';
		try {
			apiOrigin = config.apiOrigin ? new URL(config.apiOrigin).origin : '';
		} catch (error) {
			apiOrigin = '';
		}
		return url.origin === window.location.origin || url.origin === apiOrigin ? url.toString() : null;
	};
	var safeHttpUrl = function (value) {
		var url = parseHttpUrl(value);
		return url ? url.toString() : null;
	};
	var formatDate = function (value) {
		if (!value) { return '—'; }
		var date = new Date(value);
		return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat(undefined, { dateStyle: 'long', timeStyle: 'short' }).format(date);
	};
	var createImageCard = function (url, label) {
		var safeUrl = safeAppUrl(url);
		if (!safeUrl) {
			return null;
		}
		var figure = document.createElement('figure');
		figure.className = 'try-on-image-card';
		var link = document.createElement('a');
		link.href = safeUrl;
		link.target = '_blank';
		link.rel = 'noopener';
		var image = document.createElement('img');
		image.src = safeUrl;
		image.alt = label;
		var caption = document.createElement('figcaption');
		caption.textContent = label;
		link.append(image);
		figure.append(link, caption);
		return figure;
	};
	var renderTryOn = function (tryOn) {
		document.querySelector('[data-detail-status]').textContent = (tryOn.status && tryOn.status.label) || 'Unknown';
		document.querySelector('[data-detail-created]').textContent = formatDate(tryOn.created_at);
		document.querySelector('[data-detail-finished]').textContent = formatDate(tryOn.finished_at);
		document.querySelector('[data-detail-duration]').textContent = Number.isFinite(Number(tryOn.duration_seconds)) ? Number(tryOn.duration_seconds).toFixed(0) + ' seconds' : '—';
		document.querySelector('[data-detail-product]').textContent = (tryOn.product && (tryOn.product.title || tryOn.product.handle)) || '—';
		var identifierContainer = document.querySelector('[data-detail-product-identifier-container]');
		var identifier = tryOn.product && tryOn.product.identifier;
		identifierContainer.hidden = !identifier;
		document.querySelector('[data-detail-product-identifier]').textContent = identifier || '';
		document.querySelector('[data-detail-category]').textContent = tryOn.category || '—';
		document.querySelector('[data-detail-subcategory]').textContent = tryOn.subcategory || '—';
		document.querySelector('[data-detail-description]').textContent = tryOn.description || '—';
		document.querySelector('[data-detail-user-instructions]').textContent = tryOn.user_instructions || '—';
		document.querySelector('[data-detail-ip]').textContent = (tryOn.network && tryOn.network.ip) || '—';
		document.querySelector('[data-detail-location]').textContent = (tryOn.network && tryOn.network.location) || 'Unknown';
		var reasonContainer = document.querySelector('[data-detail-dislike-reason-container]');
		reasonContainer.hidden = !tryOn.dislike_reason_label;
		document.querySelector('[data-detail-dislike-reason]').textContent = tryOn.dislike_reason_label || '';
		var pageLink = document.querySelector('[data-detail-url]');
		var productUrl = tryOn.product && tryOn.product.url ? safeHttpUrl(tryOn.product.url) : null;
		if (productUrl) {
			pageLink.href = productUrl;
			pageLink.textContent = productUrl;
		} else {
			pageLink.removeAttribute('href');
			pageLink.textContent = '—';
		}
		var images = [];
		if (tryOn.images && tryOn.images.location_url) { images.push([tryOn.images.location_url, 'Shopper photo']); }
		((tryOn.images && tryOn.images.product_urls) || []).forEach(function (url, index) {
			images.push([url, index === 0 ? 'Product photo' : 'Product photo ' + (index + 1)]);
		});
		if (tryOn.images && tryOn.images.result_url) { images.push([tryOn.images.result_url, 'Try-on result']); }
		imageGallery.replaceChildren.apply(imageGallery, images.map(function (item) { return createImageCard(item[0], item[1]); }).filter(Boolean));
		var videoUrl = safeHttpUrl(tryOn.ai_video_url);
		if (videoUrl) {
			var card = document.createElement('figure');
			card.className = 'try-on-image-card';
			var video = document.createElement('video');
			video.src = videoUrl;
			video.controls = true;
			video.playsInline = true;
			var caption = document.createElement('figcaption');
			caption.textContent = 'Try-on motion preview';
			card.append(video, caption);
			imageGallery.append(card);
		}
		imagesExpired.hidden = !(tryOn.images && tryOn.images.expired);
		var actions = document.querySelector('[data-detail-actions]');
		var badges = ((tryOn.actions || []).map(function (item) {
			var badge = document.createElement('span');
			badge.className = 'noguess-badge';
			badge.textContent = item.symbol + ' ' + item.label;
			return badge;
		}));
		if (!badges.length) {
			var empty = document.createElement('span');
			empty.className = 'noguess-badge';
			empty.textContent = 'No recorded customer actions';
			badges.push(empty);
		}
		actions.replaceChildren.apply(actions, badges);
		content.hidden = false;
	};
	fetch(config.tryOnUrl, {
		cache: 'no-store',
		credentials: 'same-origin',
		headers: { Accept: 'application/json', 'X-WP-Nonce': config.nonce || '' },
	}).then(function (response) {
		return response.json().then(function (payload) {
			if (!response.ok || !payload.data || !payload.data.id) {
				throw new Error('Try-on details could not be loaded.');
			}
			renderTryOn(payload.data);
		});
	}).catch(function () {
		errorMessage.textContent = 'Try-on details could not be loaded.';
		errorBanner.hidden = false;
	}).finally(function () {
		loading.hidden = true;
	});
})();
