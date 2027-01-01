(function () {
	var productNode = document.getElementById('noguess-woocommerce-product');
	var config = window.noguessStorefront || {};

	if (!productNode || !config.bootstrapUrl) {
		return;
	}

	var loadWidget = function (bootstrap) {
		var existing = document.querySelector('script[data-noguess-woocommerce-widget]');
		if (existing) {
			existing.dataset.woocommerceBootstrap = JSON.stringify(bootstrap);
			window.dispatchEvent(new CustomEvent('noguess:woocommerce:reload'));
			return;
		}

		var script = document.createElement('script');
		script.type = 'module';
		script.src = bootstrap.widget_url;
		script.dataset.noguessWoocommerceWidget = '';
		script.dataset.storeId = String(bootstrap.store_id || config.storeId || '');
		script.dataset.woocommerceProductData = '#noguess-woocommerce-product';
		script.dataset.woocommerceBootstrapUrl = config.bootstrapUrl;
		script.dataset.woocommerceBootstrap = JSON.stringify(bootstrap);
		document.head.appendChild(script);
	};

	fetch(config.bootstrapUrl, {
		headers: { Accept: 'application/json' },
		credentials: 'same-origin',
	})
		.then(function (response) {
			if (!response.ok) {
				throw new Error('NoGuess bootstrap failed with status ' + response.status + '.');
			}
			return response.json();
		})
		.then(function (payload) {
			var bootstrap = payload && payload.data ? payload.data : payload;
			if (!bootstrap || !bootstrap.widget_url || !bootstrap.storefront_token) {
				throw new Error('NoGuess bootstrap response is incomplete.');
			}
			loadWidget(bootstrap);
		})
		.catch(function (error) {
			if (window.console && console.error) {
				console.error('Failed to load NoGuess.', error);
			}
		});

	if (window.jQuery) {
		window.jQuery(document.body).on('found_variation', function (event, variation) {
			document.dispatchEvent(new CustomEvent('noguess:woocommerce:variation', { detail: { variation: variation } }));
		});
		window.jQuery(document.body).on('reset_data', function () {
			document.dispatchEvent(new CustomEvent('noguess:woocommerce:reset'));
		});
		window.jQuery(document.body).on('added_to_cart', function () {
			document.dispatchEvent(new CustomEvent('noguess:woocommerce:added-to-cart'));
		});
	}
})();
