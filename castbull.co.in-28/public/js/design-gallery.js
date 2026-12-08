// Design Gallery JavaScript with Premium Studio Animations, Filtering, & Search
document.addEventListener('DOMContentLoaded', function () {
    // Check if required elements exist
    if (!document.getElementById('cs_design_lightbox')) return;

    // Lightbox elements
    const lightbox = document.getElementById('cs_design_lightbox');
    const lightboxImg = document.getElementById('cs_lightbox_img');
    const lightboxTitle = document.getElementById('cs_lightbox_title');
    const lightboxTag = document.getElementById('cs_lightbox_tag');
    const lightboxDescription = document.getElementById('cs_lightbox_description');
    const lightboxOverlay = document.getElementById('cs_lightbox_overlay');
    const lightboxClose = document.getElementById('cs_lightbox_close');
    const lightboxSubtotal = document.getElementById('cs_lightbox_subtotal');
    const qtyInput = document.getElementById('cs_lightbox_qty');

    const designItems = document.querySelectorAll('.cs_design_item');
    const gridContainer = document.getElementById('cs_design_grid');
    const emptyState = document.getElementById('cs_no_results');
    
    let currentIndex = 0;
    let isAnimating = false;
    let currentBasePrice = 0;

    // Recalculate Subtotal and Order Breakdown inside Modal
    function updateSubtotal() {
        if (!qtyInput) return;
        const qty = parseInt(qtyInput.value) || 1;
        const symbol = window.__currency?.symbol || '$';
        const rate = window.__currency?.rate || 1;
        const unitPrice = (currentBasePrice * rate).toFixed(2);
        
        const selectedSizeInput = document.getElementById('selected_size');
        const selectedSizes = selectedSizeInput && selectedSizeInput.value ? selectedSizeInput.value.split(',').map(s => s.trim()).filter(Boolean) : [];
        const sizeCount = selectedSizes.length > 0 ? selectedSizes.length : 1;
        const totalUnits = qty * sizeCount;
        const total = (currentBasePrice * rate * totalUnits).toFixed(2);

        // Update Subtotal element
        if (lightboxSubtotal) {
            lightboxSubtotal.textContent = `${symbol}${total}`;
        }

        // Update Breakdown line if present
        const breakdownEl = document.getElementById('cs_calc_breakdown');
        if (breakdownEl) {
            if (sizeCount > 1) {
                breakdownEl.textContent = `${sizeCount} sizes × ${qty} qty = ${totalUnits} units`;
            } else {
                breakdownEl.textContent = `1 size × ${qty} qty = ${totalUnits} unit`;
            }
        }

        // Update Unit Price line if present
        const unitPriceEl = document.getElementById('cs_calc_unit_price');
        if (unitPriceEl) {
            unitPriceEl.textContent = `Unit: ${symbol}${unitPrice}`;
        }

        // Update selected sizes badge if present
        const sizesBadge = document.getElementById('cs_sizes_selected_badge');
        if (sizesBadge) {
            sizesBadge.textContent = `${sizeCount} ${sizeCount === 1 ? 'size selected' : 'sizes selected'}`;
        }
    }

    // Premium lightbox opening with smooth scaling
    function openLightbox(index) {
        if (isAnimating) return;
        isAnimating = true;

        const item = designItems[index];
        if (!item) return;

        const img = item.querySelector('img');
        const title = item.querySelector('.cs_design_title');
        const tag = item.querySelector('.badge-tag-pill') || item.querySelector('.cs_design_tag');

        lightboxImg.src = img ? img.src : item.getAttribute('data-src');
        lightboxImg.style.opacity = '0';
        lightboxImg.style.transform = 'scale(0.95) translateY(10px)';

        lightboxTitle.textContent = title ? title.textContent : '';
        const tagText = (tag ? tag.textContent : (item.getAttribute('data-tag') || '')).trim();
        if (lightboxTag) {
            if (tagText && tagText.toLowerCase() !== 'null' && tagText.toLowerCase() !== 'n/a') {
                lightboxTag.textContent = tagText;
                lightboxTag.style.display = 'inline-block';
            } else {
                lightboxTag.style.display = 'none';
            }
        }

        const priceEl = document.getElementById('cs_lightbox_price');
        const descEl = document.getElementById('cs_lightbox_description');

        currentBasePrice = parseFloat(item.getAttribute('data-price')) || 0;
        
        if (priceEl) {
            const symbol = window.__currency?.symbol || '$';
            const rate = window.__currency?.rate || 1;
            const formattedPrice = (currentBasePrice * rate).toFixed(2);
            priceEl.innerHTML = `${symbol}${formattedPrice} <span class="badge bg-light text-muted font-weight-normal border ms-2" style="font-size: 11px;">Incl. GST</span>`;
        }

        if (descEl) {
            const desc = item.getAttribute('data-description');
            if (desc && desc.trim().length > 2) {
                descEl.textContent = desc.trim();
                descEl.style.display = 'block';
            } else {
                descEl.style.display = 'none';
            }
        }

        if (qtyInput) {
            qtyInput.value = 1;
        }
        updateSubtotal();

        // Populate Type and Badges
        const typeEl = document.getElementById('cs_lightbox_type');
        const typeVal = (item.getAttribute('data-type') || '').trim();
        if (typeEl) {
            if (typeVal && typeVal.toLowerCase() !== 'null' && typeVal.toLowerCase() !== 'n/a') {
                typeEl.textContent = typeVal;
                typeEl.style.display = 'inline-block';
            } else {
                typeEl.style.display = 'none';
            }
        }

        const badgeVal = (item.getAttribute('data-badge') || '').trim();
        const badgeTypeVal = (item.getAttribute('data-badgetype') || '').trim();
        const badgePill = document.getElementById('cs_lightbox_badge_pill');
        if (badgePill) {
            const hasBadge = badgeVal && badgeVal.toLowerCase() !== 'null' && badgeVal.toLowerCase() !== 'n/a';
            const hasStyle = badgeTypeVal && badgeTypeVal.toLowerCase() !== 'null' && badgeTypeVal.toLowerCase() !== 'n/a';
            if (hasBadge || hasStyle) {
                const parts = [];
                if (hasBadge) parts.push(`Batch: ${badgeVal}`);
                if (hasStyle) parts.push(`Style: ${badgeTypeVal}`);
                badgePill.textContent = parts.join(' • ');
                badgePill.style.display = 'inline-block';
            } else {
                badgePill.style.display = 'none';
            }
        }

        // Populate Specifications Detail Box
        const specClothEl = document.getElementById('modal_spec_cloth');
        if (specClothEl) specClothEl.textContent = item.getAttribute('data-cloth') || 'Standard';

        const specBadgeEl = document.getElementById('modal_spec_badge');
        if (specBadgeEl) specBadgeEl.textContent = badgeVal || 'N/A';

        const specStyleEl = document.getElementById('modal_spec_badgetype');
        if (specStyleEl) specStyleEl.textContent = badgeTypeVal || 'N/A';

        // Parse GSM data
        let gsmData = [];
        try { gsmData = JSON.parse(item.getAttribute('data-gsm') || '[]'); } catch(e){}
        const specGsmEl = document.getElementById('modal_spec_gsm');
        if (specGsmEl) {
            specGsmEl.textContent = gsmData.length > 0 ? gsmData.join(', ') + ' GSM' : 'Standard';
        }

        // Populate Dynamic Features
        let featuresData = [];
        try { featuresData = JSON.parse(item.getAttribute('data-features') || '[]'); } catch(e){}
        const featSection = document.getElementById('cs_lightbox_features_section');
        const featContainer = document.getElementById('cs_lightbox_features_container');
        if (featSection && featContainer) {
            featContainer.innerHTML = '';
            if (featuresData && featuresData.length > 0) {
                featSection.style.display = 'block';
                featuresData.forEach(feat => {
                    if (!feat || !feat.trim()) return;
                    const span = document.createElement('span');
                    span.className = 'cs_feat_badge';
                    span.innerHTML = `<i class="fa-solid fa-check text-success me-1"></i> ${feat.trim()}`;
                    featContainer.appendChild(span);
                });
            } else {
                featSection.style.display = 'none';
            }
        }

        // Step 3: Populate GSM Selector
        const gsmSection = document.getElementById('cs_gsm_section');
        const gsmContainer = document.getElementById('cs_lightbox_gsm_container');
        const selectedGsmInput = document.getElementById('selected_gsm');
        if (gsmSection && gsmContainer) {
            gsmContainer.innerHTML = '';
            if (gsmData && gsmData.length > 0) {
                gsmSection.style.display = 'block';
                gsmData.forEach((g, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cs_gsm_btn' + (idx === 0 ? ' active' : '');
                    btn.textContent = g + ' GSM';
                    btn.addEventListener('click', function() {
                        document.querySelectorAll('.cs_gsm_btn').forEach(b => b.classList.remove('active'));
                        this.classList.add('active');
                        if (selectedGsmInput) selectedGsmInput.value = g;
                    });
                    if (idx === 0 && selectedGsmInput) selectedGsmInput.value = g;
                    gsmContainer.appendChild(btn);
                });
            } else {
                gsmSection.style.display = 'none';
                if (selectedGsmInput) selectedGsmInput.value = '';
            }
        }

        // Step 4: Populate Colors Selector
        let colorsData = [];
        try { colorsData = JSON.parse(item.getAttribute('data-colors') || '[]'); } catch(e){}
        const colorSection = document.getElementById('cs_color_section');
        const colorContainer = document.getElementById('cs_lightbox_colors_container');
        const selectedColorInput = document.getElementById('selected_color');
        const colorLabel = document.getElementById('cs_selected_color_label');
        if (colorSection && colorContainer) {
            colorContainer.innerHTML = '';
            if (colorsData && colorsData.length > 0) {
                colorSection.style.display = 'block';
                colorsData.forEach((col, idx) => {
                    if (!col) return;
                    const dot = document.createElement('span');
                    dot.className = 'cs_modal_color_circle' + (idx === 0 ? ' active' : '');
                    dot.style.backgroundColor = col;
                    dot.title = col;
                    dot.addEventListener('click', function() {
                        document.querySelectorAll('.cs_modal_color_circle').forEach(d => d.classList.remove('active'));
                        this.classList.add('active');
                        if (selectedColorInput) selectedColorInput.value = col;
                        if (colorLabel) colorLabel.textContent = col;
                    });
                    if (idx === 0) {
                        if (selectedColorInput) selectedColorInput.value = col;
                        if (colorLabel) colorLabel.textContent = col;
                    }
                    colorContainer.appendChild(dot);
                });
            } else {
                colorSection.style.display = 'none';
                if (selectedColorInput) selectedColorInput.value = '';
                if (colorLabel) colorLabel.textContent = '';
            }
        }

        // Populate Sizes (Multi-Select Enabled) and Cloth Types
        const sizeContainer = document.getElementById('cs_lightbox_sizes');
        const clothSelect = document.getElementById('cs_lightbox_cloth');
        const selectedSizeInput = document.getElementById('selected_size');
        const sizeSection = document.getElementById('cs_size_section');
        const clothSection = document.getElementById('cs_cloth_section');
        const sizesBadge = document.getElementById('cs_sizes_selected_badge');

        function updateSelectedSizesBadge(arr) {
            if (sizesBadge) {
                sizesBadge.textContent = arr.length + (arr.length === 1 ? ' size selected' : ' sizes selected');
            }
        }

        if (sizeContainer) {
            sizeContainer.innerHTML = '';
            const rawSizes = item.getAttribute('data-size') ? item.getAttribute('data-size').split(',') : [];
            const sizes = rawSizes.map(s => s.trim()).filter(Boolean);

            if (sizes.length > 0) {
                sizeSection.style.display = 'block';
                let currentSelectedSizes = [sizes[0]]; // Auto-select first size

                sizes.forEach((s, idx) => {
                    const isSelected = idx === 0;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'size-btn' + (isSelected ? ' active' : '');
                    btn.setAttribute('data-size', s);
                    btn.innerHTML = `<span class="size-text">${s}</span><i class="fa-solid fa-check ms-1 size-check" style="${isSelected ? 'display:inline-block;' : 'display:none;'} font-size: 10px;"></i>`;

                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        const val = this.getAttribute('data-size');
                        const checkIcon = this.querySelector('.size-check');

                        const allActiveBtns = sizeContainer.querySelectorAll('.size-btn.active');
                        if (this.classList.contains('active')) {
                            // Only deselect if more than 1 button is active
                            if (allActiveBtns.length > 1) {
                                this.classList.remove('active');
                                if (checkIcon) checkIcon.style.display = 'none';
                            }
                        } else {
                            this.classList.add('active');
                            if (checkIcon) checkIcon.style.display = 'inline-block';
                        }

                        const selected = Array.from(sizeContainer.querySelectorAll('.size-btn.active')).map(b => b.getAttribute('data-size')).filter(Boolean);
                        selectedSizeInput.value = selected.join(', ');
                        updateSelectedSizesBadge(selected);
                        updateSubtotal();
                    });

                    sizeContainer.appendChild(btn);
                });

                selectedSizeInput.value = currentSelectedSizes.join(', ');
                updateSelectedSizesBadge(currentSelectedSizes);
            } else {
                sizeSection.style.display = 'none';
                selectedSizeInput.value = '';
                if (sizesBadge) sizesBadge.textContent = '0 selected';
            }
        }

        if (clothSelect) {
            clothSelect.innerHTML = '';
            const cloths = item.getAttribute('data-cloth') ? item.getAttribute('data-cloth').split(',') : [];

            if (cloths.length > 0) {
                clothSection.style.display = 'block';
                cloths.forEach(cloth => {
                    const c = cloth.trim();
                    if (!c) return;
                    const option = document.createElement('option');
                    option.value = c;
                    option.textContent = c;
                    clothSelect.appendChild(option);
                });
            } else {
                clothSection.style.display = 'none';
            }
        }

        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
        currentIndex = index;

        setTimeout(() => {
            lightboxImg.style.transition = 'all 0.6s cubic-bezier(0.2, 0.8, 0.2, 1)';
            lightboxImg.style.opacity = '1';
            lightboxImg.style.transform = 'scale(1) translateY(0)';
            isAnimating = false;
        }, 300);
    }

    // Smooth lightbox closing
    function closeLightbox() {
        if (isAnimating) return;
        isAnimating = true;

        lightboxImg.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 1, 1)';
        lightboxImg.style.opacity = '0';
        lightboxImg.style.transform = 'scale(0.95)';

        setTimeout(() => {
            lightbox.classList.remove('active');
            document.body.style.overflow = '';
            isAnimating = false;
        }, 400);
    }

    window.closeLightboxGlobal = closeLightbox;

    // Event listeners for design items
    designItems.forEach((item, index) => {
        item.addEventListener('click', () => openLightbox(index));
    });

    if (lightboxOverlay) lightboxOverlay.addEventListener('click', closeLightbox);
    if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);

    if (qtyInput) {
        qtyInput.addEventListener('input', updateSubtotal);
        qtyInput.addEventListener('change', updateSubtotal);
    }

    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (!lightbox.classList.contains('active')) return;
        if (e.key === 'Escape') closeLightbox();
    });

    // ==========================================
    // STUDIO TOOLBAR: FILTER, SEARCH, & SORT
    // ==========================================
    const filterPills = document.querySelectorAll('.cs_filter_pill_btn');
    const searchInput = document.getElementById('cs_design_search');
    const sortSelect = document.getElementById('cs_design_sort');

    let activeFilter = 'all';
    let searchQuery = '';

    function applyFilterAndSearch() {
        let visibleCount = 0;

        designItems.forEach(item => {
            const matchesFilter = (activeFilter === 'all') || item.classList.contains(activeFilter);
            
            const title = (item.getAttribute('data-title') || item.querySelector('.cs_design_title')?.textContent || '').toLowerCase();
            const tag = (item.querySelector('.badge-tag-pill')?.textContent || '').toLowerCase();
            const matchesSearch = !searchQuery || title.includes(searchQuery) || tag.includes(searchQuery);

            if (matchesFilter && matchesSearch) {
                item.style.display = 'flex';
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0) scale(1)';
                }, visibleCount * 40);
                visibleCount++;
            } else {
                item.style.opacity = '0';
                item.style.transform = 'scale(0.95) translateY(10px)';
                setTimeout(() => {
                    item.style.display = 'none';
                }, 300);
            }
        });

        if (emptyState) {
            emptyState.style.display = (visibleCount === 0) ? 'block' : 'none';
        }
    }

    // Category Pills Click
    filterPills.forEach(pill => {
        pill.addEventListener('click', function (e) {
            e.preventDefault();
            filterPills.forEach(p => {
                p.classList.remove('active');
                p.parentElement.classList.remove('active');
            });
            this.classList.add('active');
            this.parentElement.classList.add('active');

            activeFilter = this.getAttribute('data-filter') || 'all';
            applyFilterAndSearch();
        });
    });

    // Search Input
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            searchQuery = this.value.trim().toLowerCase();
            applyFilterAndSearch();
        });
    }

    // Sorting Selection
    if (sortSelect && gridContainer) {
        sortSelect.addEventListener('change', function () {
            const sortVal = this.value;
            const itemsArray = Array.from(designItems);

            itemsArray.sort((a, b) => {
                const priceA = parseFloat(a.getAttribute('data-price')) || 0;
                const priceB = parseFloat(b.getAttribute('data-price')) || 0;
                const titleA = (a.querySelector('.cs_design_title')?.textContent || '').toLowerCase();
                const titleB = (b.querySelector('.cs_design_title')?.textContent || '').toLowerCase();

                if (sortVal === 'price-low') return priceA - priceB;
                if (sortVal === 'price-high') return priceB - priceA;
                if (sortVal === 'title-asc') return titleA.localeCompare(titleB);
                return parseInt(a.getAttribute('data-id')) - parseInt(b.getAttribute('data-id'));
            });

            itemsArray.forEach(item => gridContainer.appendChild(item));
            applyFilterAndSearch();
        });
    }

    // Entrance animation observer
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -40px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0) scale(1)';
                }, (index % 3) * 80);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    designItems.forEach(item => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(30px) scale(0.96)';
        item.style.transition = 'all 0.6s cubic-bezier(0.2, 0.8, 0.2, 1)';
        observer.observe(item);
    });
});
