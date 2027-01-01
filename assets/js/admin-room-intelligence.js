(() => {
    const config = window.noguessAdmin || {};
    const root = document.querySelector('[data-room-intelligence]');
    const endpoint = config.roomsUrl;
    const exportUrl = config.exportUrl;

    if (!root || !endpoint) {
        return;
    }

    const loading = document.querySelector('[data-room-loading]');
    const errorBanner = document.querySelector('[data-room-error]');
    const errorMessage = document.querySelector('[data-room-error-message]');
    const disabledBanner = document.querySelector('[data-room-disabled]');
    const filters = document.querySelector('[data-room-filters]');
    const fromInput = document.querySelector('[data-filter-from]');
    const toInput = document.querySelector('[data-filter-to]');
    const validation = document.querySelector('[data-room-validation]');
    const analysed = document.querySelector('[data-stat-analysed]');
    const analysedDescription = document.querySelector('[data-stat-analysed-description]');
    const recommendations = document.querySelector('[data-recommendations]');
    const recommendationList = document.querySelector('[data-recommendation-list]');
    const copySummary = document.querySelector('[data-copy-summary]');
    const showMore = document.querySelector('[data-show-more]');
    const recommendationNote = document.querySelector('[data-recommendation-note]');
    const disclaimer = document.querySelector('[data-disclaimer]');
    const contextCounts = document.querySelector('[data-context-counts]');
    const charts = document.querySelector('[data-charts]');
    const emptyState = document.querySelector('[data-room-empty]');
    const galleryFilters = document.querySelector('[data-gallery-filters]');
    const activeFilters = document.querySelector('[data-active-filters]');
    const gallerySummary = document.querySelector('[data-gallery-summary]');
    const gallery = document.querySelector('[data-gallery]');
    const galleryEmpty = document.querySelector('[data-gallery-empty]');
    const pagination = document.querySelector('[data-pagination]');
    const pagePrevious = document.querySelector('[data-page-previous]');
    const pageNext = document.querySelector('[data-page-next]');
    const pageLabel = document.querySelector('[data-page-label]');
    const exportButton = document.querySelector('[data-export]');
    const explore = document.querySelector('#explore-rooms');
    const presetButtons = typeof document.querySelectorAll === 'function'
        ? Array.from(document.querySelectorAll('[data-preset]'))
        : [];

    const galleryFields = [
        'room_type',
        'styles',
        'colour_palette',
        'dominant_colours',
        'possible_complementary_products',
        'visible_furnishing_stage',
        'visible_materials',
        'visible_categories',
    ];
    const reservedParams = new Set(['page', 'tab', 'try_on', 'from', 'to', 'preset', 'sort']);
    const params = typeof window.location?.search === 'string'
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();
    const state = {
        from: params.get('from') || '',
        to: params.get('to') || '',
        preset: params.get('preset') || '',
        sort: params.get('sort') === 'oldest' ? 'oldest' : 'newest',
        page: Number(params.get('page')) || 1,
        gallery: {},
        summary: '',
        expanded: false,
        scrollToGallery: false,
        lastPage: 1,
    };

    galleryFields.forEach((field) => {
        const value = params.get(field);
        if (value) {
            state.gallery[field] = value;
        }
    });

    const formatNumber = (value) => new Intl.NumberFormat().format(Number(value) || 0);

    const safeAppUrl = (value) => {
        if (typeof value !== 'string' || value === '') {
            return null;
        }

        if (value.startsWith('/') && !value.startsWith('//')) {
            return value;
        }

        try {
            const url = new URL(value, window.location.origin);
            const apiOrigin = config.apiOrigin ? new URL(config.apiOrigin).origin : '';

            return url.origin === window.location.origin || url.origin === apiOrigin ? url.toString() : null;
        } catch {
            return null;
        }
    };

    const safeColour = (value) => /^#[0-9a-fA-F]{6}$/.test(value || '') ? value : null;

    const requestJson = async (url) => {
        const response = await fetch(url, {
            cache: 'no-store',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-WP-Nonce': config.nonce || '' },
        });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            const error = new Error(`Room Intelligence request failed with status ${response.status}.`);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    const requestUrl = () => {
        if (typeof window.location?.origin !== 'string' || window.location.origin === '') {
            return endpoint;
        }

        const url = new URL(endpoint, window.location.origin);
        if (state.preset) {
            url.searchParams.set('preset', state.preset);
        }
        if (state.from) {
            url.searchParams.set('from', state.from);
        }
        if (state.to) {
            url.searchParams.set('to', state.to);
        }
        if (state.sort === 'oldest') {
            url.searchParams.set('sort', 'oldest');
        }
        if (state.page > 1) {
            url.searchParams.set('page', String(state.page));
        }
        Object.entries(state.gallery).forEach(([field, value]) => {
            if (value) {
                url.searchParams.set(field, value);
            }
        });

        return url.toString();
    };

    const syncAddress = () => {
        if (typeof window.history?.replaceState !== 'function' || typeof window.location?.search !== 'string') {
            return;
        }

        const url = new URL(window.location.href);
        ['from', 'to', 'preset', 'page', 'sort'].forEach((key) => url.searchParams.delete(key));
        Array.from(url.searchParams.keys()).forEach((key) => {
            if (!reservedParams.has(key)) {
                url.searchParams.delete(key);
            }
        });
        if (state.preset) {
            url.searchParams.set('preset', state.preset);
        } else {
            if (state.from) {
                url.searchParams.set('from', state.from);
            }
            if (state.to) {
                url.searchParams.set('to', state.to);
            }
        }
        if (state.sort === 'oldest') {
            url.searchParams.set('sort', 'oldest');
        }
        if (state.page > 1) {
            url.searchParams.set('page', String(state.page));
        }
        Object.entries(state.gallery).forEach(([field, value]) => {
            if (value) {
                url.searchParams.set(field, value);
            }
        });
        window.history.replaceState({}, '', url);
    };

    const setPresets = (activePreset) => {
        presetButtons.forEach((button) => {
            const active = String(activePreset ?? '') === button.dataset.preset;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    const renderLeaders = (leaders) => {
        (Array.isArray(leaders) ? leaders : []).forEach((leader) => {
            const card = document.querySelector(`[data-stat-leader="${leader.field}"]`);
            if (!card) {
                return;
            }

            const value = card.querySelector('[data-leader-value]');
            const detail = card.querySelector('[data-leader-detail]');
            if (value) {
                value.textContent = leader.value_label || 'Not identified';
            }
            if (detail) {
                detail.textContent = leader.value_label
                    ? `${formatNumber(leader.count)} rooms · ${leader.share ?? leader.percentage}% of checked rooms`
                    : 'No checked results';
            }
        });
    };

    const renderRecommendations = (payload) => {
        const recommendation = payload.recommendations || {};
        const actions = Array.isArray(recommendation.actions) ? recommendation.actions : [];
        state.summary = typeof recommendation.summary === 'string' ? recommendation.summary : '';

        if (recommendations) {
            recommendations.hidden = actions.length === 0;
        }
        if (recommendationNote) {
            recommendationNote.hidden = !recommendation.waiting_message;
            if (recommendation.waiting_message) {
                recommendationNote.textContent = recommendation.waiting_message;
            }
        }
        if (!recommendationList) {
            return;
        }

        recommendationList.replaceChildren(...actions.map((action, index) => {
            const card = document.createElement('article');
            card.className = 'room-recommendation-card';
            card.hidden = index >= 3 && !state.expanded;
            const title = document.createElement('h3');
            title.textContent = action.headline || '';
            const evidence = document.createElement('p');
            evidence.textContent = action.evidence || '';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'room-text-button';
            button.textContent = 'View rooms';
            button.addEventListener('click', () => {
                const next = {};
                Object.entries(action.filters || {}).forEach(([field, value]) => {
                    if (galleryFields.includes(field) && typeof value === 'string' && value !== '') {
                        next[field] = value;
                    }
                });
                state.gallery = next;
                state.page = 1;
                state.scrollToGallery = true;
                void load();
            });
            card.append(title, evidence, button);

            return card;
        }));

        const extra = Math.max(0, actions.length - 3);
        if (showMore) {
            showMore.hidden = extra === 0;
            showMore.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');
            showMore.textContent = state.expanded
                ? 'Hide extra ideas'
                : `Show ${extra} more ${extra === 1 ? 'idea' : 'ideas'}`;
        }
    };

    const renderCharts = (payload) => {
        const roomCount = Number(payload.overview?.rooms) || 0;
        const breakdowns = Array.isArray(payload.overview?.breakdowns) ? payload.overview.breakdowns : [];
        if (charts) {
            charts.hidden = roomCount === 0;
            charts.replaceChildren();
        }
        if (emptyState) {
            emptyState.hidden = roomCount !== 0;
        }
        if (!charts || roomCount === 0) {
            return;
        }

        breakdowns.forEach((breakdown) => {
            const section = document.createElement('section');
            section.className = 'room-chart';
            const title = document.createElement('h3');
            title.textContent = breakdown.title || '';
            const meta = document.createElement('p');
            meta.className = 'room-chart-meta';
            const identified = Number.isFinite(Number(breakdown.identified)) ? breakdown.identified : breakdown.assessed;
            const noun = breakdown.noun || 'value';
            meta.textContent = `${formatNumber(identified)} of ${formatNumber(roomCount)} rooms with an identified ${noun}${breakdown.multiple ? ' · Multiple selections possible' : ''}`;
            const list = document.createElement('div');
            list.className = 'room-chart-list';
            const items = Array.isArray(breakdown.items) ? breakdown.items : [];

            if (items.length === 0) {
                const empty = document.createElement('p');
                empty.textContent = breakdown.assessed ? 'No selections identified' : 'Not assessed';
                list.append(empty);
            }

            items.forEach((item) => {
                const active = state.gallery[breakdown.field] === item.value;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'room-chart-row';
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
                const label = document.createElement('span');
                label.className = 'room-chart-label';
                const name = document.createElement('span');
                name.className = 'room-chart-label';
                const colour = safeColour(item.colour);
                if (colour) {
                    const swatch = document.createElement('span');
                    swatch.className = 'room-swatch';
                    swatch.style.backgroundColor = colour;
                    swatch.setAttribute('aria-hidden', 'true');
                    name.append(swatch);
                }
                name.append(document.createTextNode(item.label || ''));
                const count = document.createElement('span');
                count.textContent = `${formatNumber(item.count)} · ${item.share ?? item.percentage}%`;
                label.append(name, count);
                const bar = document.createElement('span');
                bar.className = 'room-bar';
                bar.setAttribute('aria-hidden', 'true');
                const fill = document.createElement('span');
                const percentage = Math.max(0, Math.min(100, Number(item.width ?? item.percentage) || 0));
                fill.style.width = `${percentage}%`;
                bar.append(fill);
                button.append(label, bar);
                button.addEventListener('click', () => {
                    state.gallery[breakdown.field] = active ? '' : item.value;
                    state.page = 1;
                    state.scrollToGallery = true;
                    void load();
                });
                list.append(button);
            });

            section.append(title, meta, list);
            charts.append(section);
        });
    };

    const renderGalleryFilters = (fields) => {
        if (!galleryFilters || galleryFilters.childElementCount > 0) {
            if (galleryFilters) {
                Array.from(galleryFilters.elements).forEach((field) => {
                    if (field.name) {
                        field.value = state.gallery[field.name] || '';
                    }
                });
            }

            return;
        }

        (Array.isArray(fields) ? fields : []).forEach((field) => {
            const wrapper = document.createElement('label');
            wrapper.className = 'room-select';
            const caption = document.createElement('span');
            caption.textContent = field.label || '';
            const select = document.createElement('select');
            select.name = field.field;
            const all = document.createElement('option');
            all.value = '';
            all.textContent = 'All';
            select.append(all);
            (Array.isArray(field.options) ? field.options : []).forEach((option) => {
                const element = document.createElement('option');
                element.value = option.value;
                element.textContent = option.label;
                select.append(element);
            });
            select.value = state.gallery[field.field] || '';
            select.addEventListener('change', () => {
                state.gallery[field.field] = select.value;
                state.page = 1;
                void load();
            });
            wrapper.append(caption, select);
            galleryFilters.append(wrapper);
        });
    };

    const renderActiveFilters = (fields) => {
        if (!activeFilters) {
            return;
        }

        const labels = new Map((Array.isArray(fields) ? fields : []).map((field) => [field.field, field.label]));
        const active = Object.entries(state.gallery).filter(([field, value]) => value && labels.has(field));
        activeFilters.replaceChildren(...active.map(([field, value]) => {
            const fieldDefinition = (Array.isArray(fields) ? fields : []).find((item) => item.field === field);
            const option = fieldDefinition?.options?.find((item) => item.value === value);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'room-chip';
            button.textContent = `${labels.get(field)}: ${option?.label || value} ×`;
            button.addEventListener('click', () => {
                state.gallery[field] = '';
                state.page = 1;
                void load();
            });

            return button;
        }));

        if (active.length > 1) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'room-text-button';
            clear.textContent = 'Clear all';
            clear.addEventListener('click', () => {
                state.gallery = {};
                state.page = 1;
                void load();
            });
            activeFilters.append(clear);
        }

        activeFilters.hidden = active.length === 0;
    };

    const renderRooms = (payload) => {
        const roomGallery = payload.gallery || {};
        const rooms = Array.isArray(roomGallery.rooms) ? roomGallery.rooms : [];
        const total = Number(roomGallery.total) || 0;
        const retentionDays = Number(roomGallery.retention_days) || 7;
        const tryOnCount = Number(roomGallery.try_ons);
        const tryOnNote = Number.isFinite(tryOnCount) && tryOnCount !== total
            ? ` · ${formatNumber(tryOnCount)} try-ons`
            : '';
        if (gallerySummary) {
            gallerySummary.textContent = `${formatNumber(total)} matching ${total === 1 ? 'room' : 'rooms'}${tryOnNote} · Gallery filters apply only to the rooms below. Photos are retained for ${formatNumber(retentionDays)} days.`;
        }
        if (galleryEmpty) {
            galleryEmpty.hidden = rooms.length !== 0;
            galleryEmpty.textContent = total === 0 ? 'No rooms match these filters.' : 'No rooms on this page.';
        }
        if (gallery) {
            gallery.replaceChildren(...rooms.map((room) => {
                const article = document.createElement('article');
                article.className = 'room-card';
                const photoUrl = safeAppUrl(room.photo_url);
                const wpTryOnUrl = (id) => id ? `${config.tryOnsPageUrl}&try_on=${encodeURIComponent(id)}` : null;
                const missing = document.createElement('div');
                missing.className = 'room-photo-missing';
                missing.textContent = 'Photo no longer available';
                if (photoUrl) {
                    const image = document.createElement('img');
                    image.className = 'room-photo';
                    image.alt = `${room.room_type || 'Room'} — original room photo`;
                    image.loading = 'lazy';
                    image.addEventListener('error', () => {
                        image.hidden = true;
                        missing.hidden = false;
                    });
                    missing.hidden = true;
                    image.src = photoUrl;
                    article.append(image);
                }
                article.append(missing);

                const body = document.createElement('div');
                body.className = 'room-card-body';
                const title = document.createElement('h3');
                title.textContent = room.room_type || 'Room';
                const meta = document.createElement('p');
                meta.className = 'room-card-meta';
                const groupedTryOns = Array.isArray(room.try_ons) ? room.try_ons : [];
                meta.textContent = groupedTryOns.length > 1
                    ? `${formatNumber(groupedTryOns.length)} try-ons of this room`
                    : (room.created_label || '');
                const details = document.createElement('dl');
                [
                    ['Style', room.style],
                    ['Colours', room.colours],
                    ['Furnishing ideas', room.furnishing_ideas],
                ].forEach(([label, value]) => {
                    const row = document.createElement('div');
                    const term = document.createElement('dt');
                    term.textContent = label;
                    const description = document.createElement('dd');
                    description.textContent = value || 'Not identified';
                    row.append(term, description);
                    details.append(row);
                });
                body.append(title, meta, details);
                if (room.limited) {
                    const limited = document.createElement('p');
                    limited.textContent = 'Limited observation quality';
                    body.append(limited);
                }
                if (groupedTryOns.length > 1) {
                    const list = document.createElement('div');
                    list.className = 'room-try-on-list';
                    groupedTryOns.forEach((tryOn) => {
                        const tryOnUrl = wpTryOnUrl(tryOn.try_on_url);
                        if (!tryOnUrl) {
                            return;
                        }
                        const link = document.createElement('a');
                        link.href = tryOnUrl;
                        link.textContent = tryOn.created_label || 'View try-on';
                        list.append(link);
                    });
                    body.append(list);
                } else {
                    const tryOnUrl = wpTryOnUrl(room.try_on_url);
                    if (tryOnUrl) {
                        const link = document.createElement('a');
                        link.href = tryOnUrl;
                        link.textContent = 'View try-on';
                        body.append(link);
                    }
                }
                article.append(body);

                return article;
            }));
        }

        const currentPage = Number(roomGallery.pagination?.current_page) || 1;
        const lastPage = Number(roomGallery.pagination?.last_page) || 1;
        state.page = currentPage;
        state.lastPage = lastPage;
        if (pagination) {
            pagination.hidden = lastPage <= 1;
        }
        if (pageLabel) {
            pageLabel.textContent = `Page ${currentPage} of ${lastPage}`;
        }
        if (pagePrevious) {
            pagePrevious.disabled = currentPage <= 1;
        }
        if (pageNext) {
            pageNext.disabled = currentPage >= lastPage;
        }
    };

    const showFailure = (error) => {
        if (loading) {
            loading.hidden = true;
        }

        const disabled = error.status === 403 && error.payload?.error === 'room_intelligence_disabled';
        if (disabledBanner) {
            disabledBanner.hidden = !disabled;
        }
        if (disabled) {
            root.hidden = true;
            if (exportButton) {
                exportButton.disabled = true;
            }
            if (errorBanner) {
                errorBanner.hidden = true;
            }

            return;
        }

        const errors = error.payload?.errors;
        if (error.status === 422 && errors && typeof errors === 'object') {
            const message = Object.values(errors).flat()[0];
            if (validation && message) {
                validation.hidden = false;
                validation.textContent = String(message);
            }
        }

        if (errorBanner && errorMessage) {
            errorMessage.textContent = error.status === 401 || error.status === 403
                ? 'Reconnect NoGuess and try again.'
                : 'Room Intelligence could not be loaded. Please try again.';
            errorBanner.hidden = error.status === 422 && root.hidden === false;
        }
    };

    const render = (payload) => {
        root.hidden = false;
        if (loading) {
            loading.hidden = true;
        }
        if (errorBanner) {
            errorBanner.hidden = true;
        }
        if (disabledBanner) {
            disabledBanner.hidden = true;
        }
        if (validation) {
            validation.hidden = true;
        }
        if (exportButton) {
            exportButton.disabled = false;
        }

        state.from = payload.range?.from || state.from;
        state.to = payload.range?.to || state.to;
        state.preset = payload.range?.active_preset ? String(payload.range.active_preset) : '';
        if (fromInput) {
            fromInput.value = state.from;
        }
        if (toInput) {
            toInput.value = state.to;
        }
        setPresets(payload.range?.active_preset);
        const sortSelect = document.querySelector('[data-room-sort]');
        if (sortSelect) {
            sortSelect.value = payload.range?.sort === 'oldest' ? 'oldest' : 'newest';
        }
        state.sort = payload.range?.sort === 'oldest' ? 'oldest' : 'newest';
        if (analysed) {
            analysed.textContent = formatNumber(payload.overview?.total ?? payload.overview?.analysed);
        }
        if (analysedDescription) {
            analysedDescription.textContent = `${formatNumber(payload.overview?.rooms)} with room insights · ${formatNumber(payload.overview?.insufficient)} insufficient context`;
        }
        renderLeaders(payload.overview?.leaders);
        renderRecommendations(payload);
        if (disclaimer && payload.disclaimer) {
            disclaimer.textContent = payload.disclaimer;
        }
        if (contextCounts) {
            contextCounts.textContent = `${formatNumber(payload.overview?.insufficient)} insufficient context · ${formatNumber(payload.overview?.pending)} being prepared · ${formatNumber(payload.overview?.unavailable)} unavailable`;
        }
        renderCharts(payload);
        renderGalleryFilters(payload.gallery?.fields);
        renderActiveFilters(payload.gallery?.fields);
        renderRooms(payload);
        syncAddress();

        if (state.scrollToGallery && explore?.scrollIntoView) {
            explore.scrollIntoView({ behavior: 'smooth', block: 'start' });
            state.scrollToGallery = false;
        }
    };

    const load = async () => {
        if (loading && root.hidden) {
            loading.hidden = false;
        }

        try {
            const payload = await requestJson(requestUrl());
            if (!payload?.data) {
                throw new Error('Room Intelligence response is incomplete.');
            }
            render(payload.data);
        } catch (error) {
            console.error(error);
            showFailure(error);
        }
    };

    document.querySelector('[data-room-sort]')?.addEventListener('change', (event) => {
        state.sort = event.target?.value === 'oldest' ? 'oldest' : 'newest';
        state.page = 1;
        void load();
    });

    filters?.addEventListener('submit', (event) => {
        event.preventDefault();
        state.from = fromInput?.value || '';
        state.to = toInput?.value || '';
        state.preset = '';
        state.page = 1;
        void load();
    });

    presetButtons.forEach((button) => {
        button.addEventListener('click', () => {
            state.preset = button.dataset.preset || '';
            state.from = '';
            state.to = '';
            state.page = 1;
            void load();
        });
    });

    showMore?.addEventListener('click', () => {
        state.expanded = !state.expanded;
        recommendationList?.querySelectorAll('.room-recommendation-card').forEach((card, index) => {
            card.hidden = index >= 3 && !state.expanded;
        });
        const extra = Math.max(0, (recommendationList?.children.length || 0) - 3);
        showMore.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');
        showMore.textContent = state.expanded
            ? 'Hide extra ideas'
            : `Show ${extra} more ${extra === 1 ? 'idea' : 'ideas'}`;
    });

    copySummary?.addEventListener('click', async () => {
        if (!state.summary || !navigator.clipboard?.writeText) {
            return;
        }

        try {
            await navigator.clipboard.writeText(state.summary);
            copySummary.textContent = 'Copied';
            window.setTimeout(() => {
                copySummary.textContent = 'Copy summary';
            }, 2000);
        } catch (error) {
            console.error(error);
        }
    });

    pagePrevious?.addEventListener('click', () => {
        if (state.page > 1) {
            state.page -= 1;
            void load();
        }
    });

    pageNext?.addEventListener('click', () => {
        if (state.page < state.lastPage) {
            state.page += 1;
            void load();
        }
    });

    exportButton?.addEventListener('click', async () => {
        if (!exportUrl || exportButton.disabled) {
            return;
        }

        const url = new URL(exportUrl, window.location.origin);
        if (state.from) {
            url.searchParams.set('from', state.from);
        }
        if (state.to) {
            url.searchParams.set('to', state.to);
        }
        if (state.sort === 'oldest') {
            url.searchParams.set('sort', 'oldest');
        }
        Object.entries(state.gallery).forEach(([field, value]) => {
            if (value) {
                url.searchParams.set(field, value);
            }
        });

        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'text/csv' },
            });
            if (!response.ok) {
                throw new Error(`Room Intelligence export failed with status ${response.status}.`);
            }
            const blob = await response.blob();
            const link = document.createElement('a');
            const objectUrl = URL.createObjectURL(blob);
            link.href = objectUrl;
            link.download = 'room-intelligence.csv';
            document.body.append(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(objectUrl);
        } catch (error) {
            console.error(error);
            if (errorMessage) {
                errorMessage.textContent = 'The CSV download could not be started. Please try again.';
            }
            if (errorBanner) {
                errorBanner.hidden = false;
            }
        }
    });

    void load();
})();
