/**
 * ProductEngine — Product data loading, color/size selection, live pricing.
 * Extends BaseEngine.
 */
class ProductEngine extends DesignLab.BaseEngine {
    constructor(canvasManager, app) {
        super(canvasManager);
        this.app = app;
        this.productData = null;
        this.activeColorId = null;
        this.activeSize = null;
        this.selectedSizes = {};

        // Read product ID from DOM — fail hard if missing
        const hiddenInput = document.getElementById('customproduct_id');
        if (!hiddenInput || !hiddenInput.value) {
            this.bus.emit('ui:notify', { msg: 'No product selected. Please go back and choose a product.', icon: 'error' });
            console.error('[ProductEngine] Missing #customproduct_id hidden input.');
            return;
        }
        this.productId = hiddenInput.value; // keep as string (supports UUID)
    }

    /* ── Async init (called from TShirtCustomizer) ────────────────── */
    async init() {
        await this._fetchProductData();
        this._setupEventListeners();
    }

    /* ── Fetch ────────────────────────────────────────────────────── */
    async _fetchProductData() {
        this._showLoading(true);
        try {
            const response = await fetch(`/api/customproducts/${this.productId}/designer-data-v2`);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'API returned success:false');

            this.productData = data;
            console.log('[ProductEngine] Loaded product data:', data);

            this._renderProductDetails();
            const initialColorId = (data.colors && data.colors.length > 0) ? data.colors[0].id : null;
            this._applyColor(initialColorId);

            // Set initial mockup
            const mockupImg = document.getElementById('product-mockup-main');
            const firstView = data.colors?.[0]?.views?.front;
            console.log('[ProductEngine] Initial mockup image source:', firstView);

            if (mockupImg && firstView) mockupImg.src = firstView;


            // Dynamically build print-area rects from API printable_rect if available
            this._printAreaRects = {
                'front': { x: 195, y: 120, width: 210, height: 350 },
                'back': { x: 195, y: 130, width: 210, height: 330 },
                'right-shoulder': { x: 180, y: 100, width: 190, height: 280 },
                'left-shoulder': { x: 250, y: 110, width: 150, height: 200 }
            };

            if (data.printable_rect) {
                try {
                    const parsed = typeof data.printable_rect === 'string' ? JSON.parse(data.printable_rect) : data.printable_rect;
                    if (parsed && typeof parsed === 'object') {
                        const containerWidth = 600;
                        const containerHeight = 600;

                        ['front', 'back', 'left', 'right'].forEach(viewKey => {
                            const conf = parsed[viewKey];
                            if (conf && conf.enabled !== false) {
                                const targetKey = viewKey === 'left' ? 'left-shoulder' : (viewKey === 'right' ? 'right-shoulder' : viewKey);
                                const x = Math.round(((conf.left ?? 25) / 100) * containerWidth);
                                const y = Math.round(((conf.top ?? 25) / 100) * containerHeight);
                                const w = Math.round(((conf.width ?? 40) / 100) * containerWidth);
                                const h = Math.round(((conf.height ?? 40) / 100) * containerHeight);
                                this._printAreaRects[targetKey] = { x, y, width: w, height: h, label: conf.label };
                            }
                        });
                    }
                } catch(e) { console.error('[ProductEngine] Error parsing printable_rect:', e); }
            }

            // Apply initial front rect
            this._applyPrintAreaRect('front');

            this.bus.emit('product:loaded', data);
        } catch (err) {
            console.error('[ProductEngine] fetchProductData failed:', err);
            this.bus.emit('ui:notify', { msg: `Failed to load product: ${err.message}`, icon: 'error' });
        } finally {
            this._showLoading(false);
        }
    }

    /* ── Loading overlay ──────────────────────────────────────────── */
    _showLoading(state) {
        let overlay = document.getElementById('_product_loading');
        if (state) {
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = '_product_loading';
                Object.assign(overlay.style, {
                    position: 'fixed', inset: '0', background: 'rgba(255,255,255,0.7)',
                    zIndex: '9000', display: 'flex', alignItems: 'center', justifyContent: 'center',
                    fontFamily: 'sans-serif', fontSize: '16px', color: '#333',
                });
                overlay.innerHTML = '<div style="text-align:center"><div class="spinner" style="margin:0 auto 12px;width:36px;height:36px;border:4px solid #e5e7eb;border-top-color:#1C30A3;border-radius:50%;animation:spin 0.7s linear infinite"></div>Loading product…</div>';
                // Inject spinner animation once
                if (!document.getElementById('_spin_css')) {
                    const s = document.createElement('style');
                    s.id = '_spin_css';
                    s.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
                    document.head.appendChild(s);
                }
                document.body.appendChild(overlay);
            }
        } else {
            overlay?.remove();
        }
    }

    /* ── Render product details ───────────────────────────────────── */
    _renderProductDetails() {
        const nameEl = document.getElementById('footer-product-name');
        if (nameEl) nameEl.textContent = this.productData.product_name || '';

        const symbol = window.__currency?.symbol || '$';
        const rate = window.__currency?.rate || 1.0;
        const priceEl = document.getElementById('total-price');
        if (priceEl) {
            const convertedPrice = (parseFloat(this.productData.base_price || 0) * rate).toFixed(2);
            priceEl.textContent = `${symbol}${convertedPrice}`;
        }

        this._renderColorGrid();
        this._renderSizeGrid();
        this._renderQuantitySettings();
        this._toggleViewButtons();
    }

    /**
     * Show/Hide view buttons (Back, Shoulder) based on product data
     */
    _toggleViewButtons() {
        if (!this.productData) return;
        
        // Find active or first color views
        const color = this.productData.colors?.find(c => String(c.id) === String(this.activeColorId)) || this.productData.colors?.[0];
        const views = color ? (color.views || {}) : {};

        // Back view is available if is_two_sided or view 'back' has an image URL
        const hasBack = !!(this.productData.is_two_sided || views['back']);
        const backBtn = document.querySelector('.cs_view_btn[data-view="back"]');
        if (backBtn) {
            backBtn.style.display = hasBack ? 'flex' : 'none';
        }

        // Right Shoulder view is available only if product or color actually has a right-shoulder image
        const hasRight = !!(this.productData.has_right_shoulder || views['right-shoulder']);
        const rightBtn = document.querySelector('.cs_view_btn[data-view="right-shoulder"]');
        if (rightBtn) {
            rightBtn.style.display = hasRight ? 'flex' : 'none';
        }

        // Left Shoulder view is available only if product or color actually has a left-shoulder image
        const hasLeft = !!(this.productData.has_left_shoulder || views['left-shoulder']);
        const leftBtn = document.querySelector('.cs_view_btn[data-view="left-shoulder"]');
        if (leftBtn) {
            leftBtn.style.display = hasLeft ? 'flex' : 'none';
        }

        // If the currently active view is not available, switch back to 'front'
        const currentActive = this.canvasManager?.activeView;
        if ((currentActive === 'back' && !hasBack) ||
            (currentActive === 'right-shoulder' && !hasRight) ||
            (currentActive === 'left-shoulder' && !hasLeft)) {
            const frontBtn = document.querySelector('.cs_view_btn[data-view="front"]');
            if (frontBtn) frontBtn.click();
        }
    }

    _renderQuantitySettings() {
        const input = document.getElementById('quantity-input');
        const setting = window.__appSetting;
        const minQ = setting?.min_quantity || 1;

        if (input && setting) {
            input.min = minQ;
            if (setting.max_quantity) input.max = setting.max_quantity;
        }

        // If no sizes have quantity, initialize the default selected size with min_quantity
        const currentTotal = Object.values(this.selectedSizes).reduce((acc, q) => acc + (parseInt(q, 10) || 0), 0);
        if (currentTotal === 0 && Object.keys(this.selectedSizes).length > 0) {
            const firstSelected = Object.keys(this.selectedSizes)[0];
            this.selectedSizes[firstSelected] = minQ;
            this._renderSizeQuantityBreakdown();
        }

        this._updateTotalQuantity();
    }

    /* ── Color grid ───────────────────────────────────────────────── */
    _renderColorGrid() {
        const grid = document.getElementById('color-grid'); // matches Blade ID
        if (!grid) return;

        grid.replaceChildren(...(this.productData.colors || []).map(color => {
            const button = document.createElement('button');
            const selected = String(this.activeColorId) === String(color.id);
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-primary' + (selected ? ' active' : '');
            button.textContent = color.color_name;
            button.setAttribute('aria-pressed', String(selected));
            button.addEventListener('click', () => {
                this._applyColor(color.id);
                grid.querySelector('[aria-pressed="true"]')?.focus();
            });
            return button;
        }));
    }

    async refreshColors() {
        const response = await fetch(`/api/customproducts/${this.productId}/designer-data-v2`, {cache: 'no-store'});
        if (!response.ok) return;
        const data = await response.json();
        if (!data.success || !Array.isArray(data.colors)) return;
        this.productData.colors = data.colors;
        const selected = data.colors.find(color => String(color.id) === String(this.activeColorId));
        this._applyColor((selected || data.colors[0])?.id);
        document.getElementById('color-grid')?.querySelector('button')?.focus();
    }

    /* ── Apply color ──────────────────────────────────────────────── */
    _applyColor(colorId) {
        // Use strict checks because '0' is a valid ID
        if (colorId === null || colorId === undefined || !this.productData) return;
        
        const color = this.productData.colors.find(c => String(c.id) === String(colorId));
        if (!color) return;

        this.activeColorId = colorId;

        // Update main mockup for active view
        const activeView = this.canvasManager.activeView;
        const mockupImg = document.getElementById('product-mockup-main');
        if (mockupImg && color.views?.[activeView]) {
            mockupImg.src = color.views[activeView];
        }

        // Update side-view thumbnails
        Object.entries(color.views || {}).forEach(([viewKey, url]) => {
            const thumb = document.querySelector(`.cs_view_btn[data-view="${viewKey}"] .view_thumb_mini`);
            if (thumb && url) thumb.style.backgroundImage = `url(${url})`;
        });

        // Update footer color label
        const colorLabel = document.getElementById('footer-product-color-name');
        if (colorLabel) colorLabel.textContent = color.color_name;

        // Re-render grid to update active dot
        this._renderColorGrid();

        // Update view buttons in case this color has different views
        this._toggleViewButtons();

        this.bus.emit('color:changed', color);
    }

    /* ── Size grid & Multi-Size Selection ─────────────────────────── */
    _renderSizeGrid() {
        const grid = document.getElementById('product-size-grid');
        if (!grid) return;
        const sizes = this.productData.sizes || ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        const setting = window.__appSetting;
        const minQ = setting?.min_quantity || 1;

        // Auto-select first size if nothing selected yet
        if (Object.keys(this.selectedSizes).length === 0 && sizes.length) {
            this.selectedSizes[sizes[0]] = minQ;
            this.activeSize = sizes[0];
        }

        this._updateSizeGridUI();
        this._renderSizeQuantityBreakdown();
        this._updateTotalQuantity();

        // Setup "Select All" toggle button
        const selectAllBtn = document.getElementById('select-all-sizes-btn');
        if (selectAllBtn && !selectAllBtn._bound) {
            selectAllBtn._bound = true;
            selectAllBtn.addEventListener('click', () => {
                const availableSizes = this.productData.sizes || ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                const allSelected = availableSizes.every(s => this.selectedSizes[s] !== undefined);

                if (allSelected) {
                    // Reset to just the first size with minQ
                    const first = availableSizes[0];
                    this.selectedSizes = { [first]: minQ };
                } else {
                    // Select all available sizes
                    const count = availableSizes.length;
                    const perSize = Math.max(1, Math.floor(minQ / count));
                    const remainder = minQ - (perSize * count);

                    availableSizes.forEach((s, idx) => {
                        if (this.selectedSizes[s] === undefined) {
                            this.selectedSizes[s] = perSize + (idx === 0 ? remainder : 0);
                        }
                    });
                }

                this._updateSizeGridUI();
                this._renderSizeQuantityBreakdown();
                this._updateTotalQuantity();
            });
        }
    }

    _updateSizeGridUI() {
        const grid = document.getElementById('product-size-grid');
        if (!grid) return;
        const sizes = this.productData.sizes || ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

        grid.innerHTML = sizes.map(size => {
            const isSelected = this.selectedSizes[size] !== undefined;
            return `
                <button type="button" class="cs_size_btn ${isSelected ? 'active' : ''}" data-size="${size}">
                    <span>${size}</span>
                    ${isSelected ? '<i class="fas fa-check cs_size_check"></i>' : ''}
                </button>
            `;
        }).join('');

        grid.querySelectorAll('.cs_size_btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const size = btn.dataset.size;
                const isSelected = this.selectedSizes[size] !== undefined;

                if (isSelected) {
                    // Check if this is the only selected size
                    if (Object.keys(this.selectedSizes).length <= 1) {
                        this.bus.emit('ui:notify', { msg: 'At least one size must remain selected.', icon: 'info' });
                        return;
                    }
                    delete this.selectedSizes[size];
                } else {
                    // Add this size with 0 so user can allocate quantity
                    this.selectedSizes[size] = 0;
                }

                this._updateSizeGridUI();
                this._renderSizeQuantityBreakdown();
                this._updateTotalQuantity();
            });
        });

        // Update "Select All" button text
        const selectAllBtn = document.getElementById('select-all-sizes-btn');
        if (selectAllBtn) {
            const allSelected = sizes.every(s => this.selectedSizes[s] !== undefined);
            selectAllBtn.textContent = allSelected ? 'Reset Size' : 'Select All';
        }
    }

    /* ── Render size-based quantity rows ──────────────────────────── */
    _renderSizeQuantityBreakdown() {
        const container = document.getElementById('size-quantity-list');
        if (!container) return;

        const sizes = Object.keys(this.selectedSizes);
        if (sizes.length === 0) {
            container.innerHTML = '<p class="text-muted small my-2">No size selected. Click a size above.</p>';
            return;
        }

        const canRemove = sizes.length > 1;

        container.innerHTML = sizes.map(size => {
            const qty = this.selectedSizes[size] !== undefined ? this.selectedSizes[size] : 0;
            return `
                <div class="cs_size_qty_row ${qty > 0 ? 'has-qty' : ''}" data-size="${size}">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span class="cs_size_qty_badge">${size}</span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Size ${size}</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <div class="cs_size_qty_stepper">
                            <button type="button" class="cs_size_stepper_btn cs_size_qty_dec" data-size="${size}" title="Decrease">-</button>
                            <input type="number" class="cs_size_qty_input" data-size="${size}" value="${qty}" min="0" max="99999" placeholder="0">
                            <button type="button" class="cs_size_stepper_btn cs_size_qty_inc" data-size="${size}" title="Increase">+</button>
                        </div>
                        ${canRemove ? `
                            <button type="button" class="cs_size_qty_remove" data-size="${size}" title="Remove size">
                                <i class="fas fa-times"></i>
                            </button>
                        ` : `
                            <span style="width: 26px; display: inline-block;"></span>
                        `}
                    </div>
                </div>
            `;
        }).join('');

        // Attach stepper and input listeners
        container.querySelectorAll('.cs_size_qty_row').forEach(row => {
            const size = row.dataset.size;
            const input = row.querySelector('.cs_size_qty_input');
            const decBtn = row.querySelector('.cs_size_qty_dec');
            const incBtn = row.querySelector('.cs_size_qty_inc');
            const removeBtn = row.querySelector('.cs_size_qty_remove');

            // Decrement
            decBtn?.addEventListener('click', () => {
                let current = parseInt(input.value, 10) || 0;
                let step = current <= 5 ? 1 : 5;
                let next = Math.max(0, current - step);
                input.value = next;
                this.selectedSizes[size] = next;
                row.classList.toggle('has-qty', next > 0);
                this._updateTotalQuantity();
            });

            // Increment
            incBtn?.addEventListener('click', () => {
                let current = parseInt(input.value, 10) || 0;
                let step = current < 5 ? 1 : 5;
                let next = current + step;
                input.value = next;
                this.selectedSizes[size] = next;
                row.classList.toggle('has-qty', next > 0);
                this._updateTotalQuantity();
            });

            // Direct input
            input?.addEventListener('input', (e) => {
                let val = parseInt(e.target.value, 10);
                if (isNaN(val) || val < 0) val = 0;
                this.selectedSizes[size] = val;
                row.classList.toggle('has-qty', val > 0);
                this._updateTotalQuantity();
            });

            // Remove button
            removeBtn?.addEventListener('click', () => {
                if (Object.keys(this.selectedSizes).length <= 1) {
                    this.bus.emit('ui:notify', { msg: 'At least one size must remain selected.', icon: 'info' });
                    return;
                }
                delete this.selectedSizes[size];
                this._updateSizeGridUI();
                this._renderSizeQuantityBreakdown();
                this._updateTotalQuantity();
            });
        });

        // Update count badge
        const countBadge = document.getElementById('cs-selected-sizes-count');
        if (countBadge) {
            countBadge.textContent = `${sizes.length} ${sizes.length === 1 ? 'Size' : 'Sizes'}`;
        }
    }

    /* ── Update total quantity & minimum requirement badge ─────────── */
    _updateTotalQuantity() {
        const total = Object.values(this.selectedSizes || {}).reduce((acc, q) => acc + (parseInt(q, 10) || 0), 0);

        // Update hidden/fallback quantity input
        const hiddenInput = document.getElementById('quantity-input');
        if (hiddenInput) hiddenInput.value = total;

        // Update total counter element
        const counter = document.getElementById('total-qty-counter');
        if (counter) counter.textContent = total;

        // App setting validation display
        const setting = window.__appSetting;
        const minQ = setting?.min_quantity || 1;
        const maxQ = setting?.max_quantity;

        const badge = document.getElementById('min-qty-status-badge');
        const alertMsg = document.getElementById('min-qty-alert-msg');
        const minReqNum = document.getElementById('min-qty-required-num');
        const minCurNum = document.getElementById('min-qty-current-num');

        if (total < minQ) {
            if (badge) {
                badge.style.background = '#fee2e2';
                badge.style.color = '#dc2626';
                badge.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i> Min: ${minQ}`;
            }
            if (alertMsg) {
                alertMsg.style.display = 'block';
                if (minReqNum) minReqNum.textContent = minQ;
                if (minCurNum) minCurNum.textContent = total;
            }
            if (counter) counter.style.color = '#dc2626';
        } else if (maxQ && total > maxQ) {
            if (badge) {
                badge.style.background = '#fee2e2';
                badge.style.color = '#dc2626';
                badge.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i> Max: ${maxQ} exceeded`;
            }
            if (alertMsg) {
                alertMsg.style.display = 'block';
                alertMsg.innerHTML = `<i class="fas fa-circle-exclamation me-1"></i> Maximum order limit is ${maxQ} units (${total} selected)`;
            }
            if (counter) counter.style.color = '#dc2626';
        } else {
            if (badge) {
                badge.style.background = '#dcfce7';
                badge.style.color = '#15803d';
                badge.innerHTML = `<i class="fas fa-check-circle me-1"></i> Min: ${minQ} met`;
            }
            if (alertMsg) alertMsg.style.display = 'none';
            if (counter) counter.style.color = '#1C30A3';
        }

        // Keep activeSize aligned with the first size that has quantity
        const activePair = Object.entries(this.selectedSizes).find(([_, q]) => (parseInt(q, 10) || 0) > 0);
        this.activeSize = activePair ? activePair[0] : (Object.keys(this.selectedSizes)[0] || 'M');

        this.bus.emit('quantity:changed', { total, selectedSizes: this.selectedSizes });
    }

    /* ── Event listeners ──────────────────────────────────────────── */
    _setupEventListeners() {
        const onModified = () => this._updatePrice();
        const onLoaded = () => this._updatePrice();
        this.listenBus('canvas:modified', onModified);
        this.listenBus('product:loaded', onLoaded);

        // When CanvasManager switches view — update mockup + price
        this.listenBus('view:changed', (view) => {
            this._updateMockupForView(view);
            this._updatePrice();
        });

        // Also listen to the pre-switch event — update mockup + print area rect
        this.listenBus('view:change', (view) => {
            this._updateMockupForView(view);
            this._applyPrintAreaRect(view);
        });
    }

    /* ── Apply static print-area rect for a given view ────────────── */
    _applyPrintAreaRect(view) {
        const rects = this._printAreaRects;
        if (!rects) return;

        // Get rect for this view, fall back to front
        const rect = rects[view] || rects['front'];
        this.canvasManager.updatePrintArea(rect, view);

        // Second print-area box — only visible on front
        const secondBox = document.getElementById('print-area-second');
        if (secondBox) {
            if (view === 'front' && rect.second) {
                const s = rect.second;
                // Position relative to the mockup image (same coordinate system as primary)
                const mockup = document.getElementById('product-mockup-main');
                const mRect = mockup ? mockup.getBoundingClientRect() : { left: 0, top: 0 };
                const parent = secondBox.offsetParent ? secondBox.offsetParent.getBoundingClientRect() : { left: 0, top: 0 };
                secondBox.style.display = 'block';
                secondBox.style.left = `${s.x}px`;
                secondBox.style.top = `${s.y}px`;
                secondBox.style.width = `${s.width}px`;
                secondBox.style.height = `${s.height}px`;
            } else {
                secondBox.style.display = 'none';
            }
        }
    }

    /* ── Update mockup image for a given view ───────────────────── */
    _updateMockupForView(view) {
        if (!this.productData || !view) return;

        const mockupImg = document.getElementById('product-mockup-main');
        
        // Find color: prioritize activeColorId, fallback to first color
        let color = this.productData.colors?.find(c => String(c.id) === String(this.activeColorId));
        if (!color && this.productData.colors?.length > 0) {
            color = this.productData.colors[0];
        }

        if (!color || !mockupImg) {
            console.warn('[ProductEngine] Cannot update mockup: no color data or image element.');
            return;
        }

        // Try exact view key; fall back to 'front'
        const imgUrl = color.views?.[view] || color.views?.['front'];
        
        if (imgUrl) {
            console.log(`[ProductEngine] Switching mockup to view: "${view}" | URL: ${imgUrl}`);
            
            // Apply a quick fade transition
            mockupImg.style.transition = 'opacity 0.2s ease-in-out';
            mockupImg.style.opacity = '0.5';
            
            const tempImg = new Image();
            tempImg.src = imgUrl;
            tempImg.onload = () => {
                console.log(`[ProductEngine] Successfully loaded view: "${view}"`);
                mockupImg.src = imgUrl;
                mockupImg.style.opacity = '1';
            };
            tempImg.onerror = () => {
                const errorMsg = `[ProductEngine] Failed to load view "${view}" at URL: ${imgUrl}`;
                console.error(errorMsg);
                mockupImg.style.opacity = '1';
                this.bus.emit('ui:notify', { msg: `Failed to load ${view} image. Please check if the image exists in the dashboard.`, icon: 'error' });
            };
        } else {
            console.warn(`[ProductEngine] No image URL found for view: "${view}"`);
        }
    }

    /* ── Pricing ──────────────────────────────────────────────────── */
    _updatePrice() {
        if (!this.productData) return;
        const basePrice = parseFloat(this.productData.base_price) || 0;
        const extraPrice = parseFloat(this.productData.extra_element_price) || 0;
        let totalObjs = 0;

        Object.values(this.canvasManager.canvases).forEach(canvas => {
            canvas.getObjects().forEach(o => {
                if (!o.isSystem && !o.excludeFromPrice && o.type !== 'rect') totalObjs++;
            });
        });

        const symbol = window.__currency?.symbol || '$';
        const rate = window.__currency?.rate || 1.0;
        const total = (basePrice + totalObjs * extraPrice) * rate;
        const priceEl = document.getElementById('total-price');
        if (priceEl) {
            priceEl.textContent = `${symbol}${total.toFixed(2)}`;
            priceEl.classList.remove('highlight');
            void priceEl.offsetWidth; // reflow
            priceEl.classList.add('highlight');
        }

        this.bus.emit('price:updated', { total, base: basePrice, extra: extraPrice, count: totalObjs });
    }

    /* ── Public getters for ExportEngine ─────────────────────────── */
    getSelectedSize() {
        if (this.selectedSizes && Object.keys(this.selectedSizes).length > 0) {
            // Filter sizes that have quantity > 0
            const activeSizes = Object.entries(this.selectedSizes)
                .filter(([_, q]) => (parseInt(q, 10) || 0) > 0);

            if (activeSizes.length === 1) {
                return activeSizes[0][0]; // Single size, e.g. "S"
            } else if (activeSizes.length > 1) {
                // Multi sizes formatted, e.g. "S: 25, M: 50, L: 25"
                return activeSizes.map(([s, q]) => `${s}: ${q}`).join(', ');
            }
        }
        return this.activeSize || Object.keys(this.selectedSizes || {})[0] || 'M';
    }

    getSelectedSizesBreakdown() {
        return { ...this.selectedSizes };
    }

    getTotalQuantity() {
        return Object.values(this.selectedSizes || {}).reduce((acc, q) => acc + (parseInt(q, 10) || 0), 0);
    }
    getSelectedColor() {
        return this.productData?.colors?.find(c => String(c.id) === String(this.activeColorId))?.color_name || 'Default';
    }

    getSelectedCatalogueColorId() {
        return this.productData?.colors?.find(c => String(c.id) === String(this.activeColorId))?.catalogue_color_id ?? null;
    }
    getExtraPrice() {
        const extraPrice = parseFloat(this.productData?.extra_element_price) || 0;
        let totalObjs = 0;
        Object.values(this.canvasManager.canvases).forEach(canvas => {
            canvas.getObjects().forEach(o => {
                if (!o.isSystem && !o.excludeFromPrice && o.type !== 'rect') totalObjs++;
            });
        });
        return totalObjs * extraPrice;
    }

    /* ── Cleanup ──────────────────────────────────────────────────── */
    destroy() {
        super.destroy();
    }
}

window.DesignLab = window.DesignLab || {};
window.DesignLab.ProductEngine = ProductEngine;
