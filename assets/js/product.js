/**
 * Single Product Logic
 */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.variations_form.cart');
    const mainImage = document.querySelector('.product-main-image');
    const thumbs = document.querySelectorAll('.product-thumb');
    let variationsImageMap = [];

    // Product Image Zoom Effect
    (function() {
        const container = document.getElementById('product-image-container');
        
        if (!container || !mainImage) return;

        const zoomLevel = 2;

        container.addEventListener('mousemove', function(e) {
            const rect = container.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const xPercent = (x / rect.width) * 100;
            const yPercent = (y / rect.height) * 100;
            
            mainImage.style.transformOrigin = xPercent + '% ' + yPercent + '%';
            mainImage.style.transform = 'scale(' + zoomLevel + ')';
        });

        container.addEventListener('mouseleave', function() {
            mainImage.style.transform = 'scale(1)';
            mainImage.style.transformOrigin = 'center center';
        });

        container.addEventListener('mouseenter', function() {
            mainImage.style.transition = 'transform 0.1s ease-out';
        });
    })();

    if (form && mainImage) {
        try {
            const mapJson = form.getAttribute('data-variations_image_map');
            if (mapJson) {
                variationsImageMap = JSON.parse(mapJson);
            }
        } catch (e) { }

        function getCurrentSelections() {
            const selects = form.querySelectorAll('select.wc-variation-select');
            const obj = {};
            selects.forEach(function (s) {
                const name = s.getAttribute('name');
                if (name && s.value) {
                    obj[name] = s.value;
                }
            });
            return obj;
        }

        function normalizeForComparison(val) {
            return String(val).toLowerCase().trim();
        }

        function compareValues(val1, val2) {
            const normalized1 = normalizeForComparison(val1);
            const normalized2 = normalizeForComparison(val2);

            if (normalized1 === normalized2) return true;

            const slug1 = normalized1.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            const slug2 = normalized2.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            return slug1 === slug2;
        }

        function findVariationBySelection() {
            const current = getCurrentSelections();
            if (Object.keys(current).length === 0) return null;

            for (let i = 0; i < variationsImageMap.length; i++) {
                const v = variationsImageMap[i];
                const attrs = v.attributes || {};
                let match = true;
                let matchedKeys = 0;

                for (const key in current) {
                    if (attrs.hasOwnProperty(key)) {
                        if (compareValues(current[key], attrs[key])) {
                            matchedKeys++;
                        } else {
                            match = false;
                            break;
                        }
                    } else {
                        match = false;
                        break;
                    }
                }

                if (match && matchedKeys === Object.keys(current).length) {
                    return v;
                }
            }
            return null;
        }

        function getValidValuesForAttribute(attributeName) {
            const current = getCurrentSelections();
            const validValues = new Set();

            for (let i = 0; i < variationsImageMap.length; i++) {
                const v = variationsImageMap[i];
                const attrs = v.attributes || {};
                let isCompatible = true;

                for (const key in current) {
                    if (key !== attributeName) {
                        if (attrs.hasOwnProperty(key)) {
                            if (!compareValues(current[key], attrs[key])) {
                                isCompatible = false;
                                break;
                            }
                        } else {
                            isCompatible = false;
                            break;
                        }
                    }
                }

                if (isCompatible && attrs.hasOwnProperty(attributeName)) {
                    const rawVal = String(attrs[attributeName]).toLowerCase().trim();
                    const slugVal = rawVal.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                    validValues.add(rawVal);
                    validValues.add(slugVal);
                }
            }

            return validValues;
        }

        function getAttributeKeys() {
            const selects = form.querySelectorAll('select.wc-variation-select');
            const keys = [];
            selects.forEach(s => {
                const name = s.getAttribute('name');
                if (name && !keys.includes(name)) keys.push(name);
            });
            return keys;
        }

        function syncAttributeUI(attributeName, value) {
            let selectName = attributeName;
            if (!selectName.startsWith('attribute_')) {
                selectName = 'attribute_' + selectName;
            }
            const cleanAttr = selectName.replace(/^attribute_/, '');

            // 1. Update <select>
            const select = form.querySelector('select[name="' + selectName + '"]');
            if (select) {
                select.value = value;
            }

            // 2. Update .generic-option buttons
            const genericContainer = form.querySelector('.generic-attribute-container[data-attribute="' + cleanAttr + '"]');
            if (genericContainer) {
                const labelElem = genericContainer.querySelector('.generic-selected-label');
                genericContainer.querySelectorAll('.generic-option').forEach(btn => {
                    const btnVal = btn.getAttribute('data-value');
                    if (compareValues(btnVal, value)) {
                        btn.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                        btn.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        if (labelElem) labelElem.textContent = btn.getAttribute('data-value-label') || btnVal;
                    } else {
                        btn.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        btn.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    }
                });
            }

            // 3. Update .size-option buttons
            const sizeButtons = form.querySelectorAll('.size-option[data-attribute="' + cleanAttr + '"], .size-option[data-attribute="pa_' + cleanAttr + '"]');
            if (sizeButtons.length > 0) {
                const sizeLabel = form.querySelector('.size-selected-label');
                sizeButtons.forEach(btn => {
                    const btnVal = btn.getAttribute('data-value');
                    if (compareValues(btnVal, value)) {
                        btn.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                        btn.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        if (sizeLabel) sizeLabel.textContent = btn.getAttribute('data-value-label') || btnVal;
                    } else {
                        btn.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        btn.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    }
                });
            }

            // 4. Update .color-option buttons
            const colorButtons = form.querySelectorAll('.color-option[data-attribute="' + cleanAttr + '"], .color-option[data-attribute="pa_' + cleanAttr + '"]');
            if (colorButtons.length > 0) {
                const colorLabel = form.querySelector('.color-selected-label');
                colorButtons.forEach(btn => {
                    const btnVal = btn.getAttribute('data-value');
                    if (compareValues(btnVal, value)) {
                        btn.classList.remove('ring-transparent');
                        btn.classList.add('ring-primary');
                        if (colorLabel) colorLabel.textContent = btn.getAttribute('data-value-label') || btnVal;
                    } else {
                        btn.classList.remove('ring-primary');
                        btn.classList.add('ring-transparent');
                    }
                });
            }

            // 5. Update .finish-option buttons
            const finishButtons = form.querySelectorAll('.finish-option[data-attribute="' + cleanAttr + '"], .finish-option[data-attribute="pa_' + cleanAttr + '"]');
            if (finishButtons.length > 0) {
                finishButtons.forEach(btn => {
                    const btnVal = btn.getAttribute('data-value');
                    if (compareValues(btnVal, value)) {
                        btn.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                        btn.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    } else {
                        btn.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                        btn.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                    }
                });
            }
        }

        function applyVariation(variation) {
            if (!variation || !variation.attributes) return;

            const attrs = variation.attributes;
            for (const key in attrs) {
                const val = attrs[key];
                if (val !== undefined && val !== null && val !== '') {
                    syncAttributeUI(key, val);
                }
            }

            if (typeof jQuery !== 'undefined') {
                jQuery(form).find('select.wc-variation-select').trigger('change');
            } else {
                form.querySelectorAll('select.wc-variation-select').forEach(s => {
                    s.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }

            setTimeout(function () {
                updateMainImageFromVariation();
                updatePriceFromVariation();
                updateDescriptionFromVariation(variation);
                updateAdditionalInfoFromVariation(variation);
                updateOptionStates();
            }, 80);
        }

        function onOptionClicked(attributeName, value) {
            let selectName = attributeName;
            if (!selectName.startsWith('attribute_')) {
                selectName = 'attribute_' + selectName;
            }

            const attrKeys = getAttributeKeys();
            const isPrimary = (attrKeys.length > 0 && attrKeys[0] === selectName);

            let targetVariation = null;

            if (isPrimary) {
                // Primary attribute (e.g. Porciones): always pick the FIRST variation that has this option
                for (let i = 0; i < variationsImageMap.length; i++) {
                    const v = variationsImageMap[i];
                    const vAttrs = v.attributes || {};
                    if (vAttrs.hasOwnProperty(selectName) && compareValues(vAttrs[selectName], value)) {
                        targetVariation = v;
                        break;
                    }
                }
            } else {
                // Subvariation (e.g. Diabetico):
                // 1. Check if current selections match with this subvariation
                const current = getCurrentSelections();
                current[selectName] = value;

                for (let i = 0; i < variationsImageMap.length; i++) {
                    const v = variationsImageMap[i];
                    const vAttrs = v.attributes || {};
                    let match = true;
                    for (const k in current) {
                        if (vAttrs.hasOwnProperty(k)) {
                            if (!compareValues(current[k], vAttrs[k])) {
                                match = false;
                                break;
                            }
                        } else {
                            match = false;
                            break;
                        }
                    }
                    if (match) {
                        targetVariation = v;
                        break;
                    }
                }

                // 2. If no match with current primary, switch to the first variation that has this subvariation
                if (!targetVariation) {
                    for (let i = 0; i < variationsImageMap.length; i++) {
                        const v = variationsImageMap[i];
                        const vAttrs = v.attributes || {};
                        if (vAttrs.hasOwnProperty(selectName) && compareValues(vAttrs[selectName], value)) {
                            targetVariation = v;
                            break;
                        }
                    }
                }
            }

            if (targetVariation) {
                applyVariation(targetVariation);
            } else {
                syncAttributeUI(selectName, value);
                if (typeof jQuery !== 'undefined') {
                    jQuery(form).find('select[name="' + selectName + '"]').trigger('change');
                }
                setTimeout(function () {
                    updateMainImageFromVariation();
                    updatePriceFromVariation();
                    updateDescriptionFromVariation();
                    updateAdditionalInfoFromVariation();
                    updateOptionStates();
                }, 80);
            }
        }

        function updateOptionStates() {
            const colorOptions = document.querySelectorAll('.color-option');
            if (colorOptions.length > 0) {
                const colorAttr = colorOptions[0].getAttribute('data-attribute');
                const colorSelectName = 'attribute_' + (colorAttr.startsWith('attribute_') ? colorAttr.substring(10) : colorAttr);
                const validColors = getValidValuesForAttribute(colorSelectName);

                colorOptions.forEach(opt => {
                    const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                    const isValid = validColors.has(optValue) || validColors.size === 0;
                    opt.style.opacity = isValid ? '1' : '0.4';
                    opt.style.cursor = 'pointer';
                });
            }

            const sizeOptions = document.querySelectorAll('.size-option');
            if (sizeOptions.length > 0) {
                const sizeAttr = sizeOptions[0].getAttribute('data-attribute');
                const sizeSelectName = 'attribute_' + (sizeAttr.startsWith('attribute_') ? sizeAttr.substring(10) : sizeAttr);
                const validSizes = getValidValuesForAttribute(sizeSelectName);

                sizeOptions.forEach(opt => {
                    const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                    const isValid = validSizes.has(optValue) || validSizes.size === 0;
                    opt.style.opacity = isValid ? '1' : '0.4';
                    opt.style.cursor = 'pointer';
                });
            }

            const genericContainers = document.querySelectorAll('.generic-attribute-container');
            genericContainers.forEach(container => {
                const genericAttr = container.getAttribute('data-attribute');
                const genericSelectName = 'attribute_' + (genericAttr.startsWith('attribute_') ? genericAttr.substring(10) : genericAttr);
                const validValues = getValidValuesForAttribute(genericSelectName);
                
                const options = container.querySelectorAll('.generic-option');
                options.forEach(opt => {
                    const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                    const isValid = validValues.has(optValue) || validValues.size === 0;
                    opt.style.opacity = isValid ? '1' : '0.4';
                    opt.style.cursor = 'pointer';
                });
            });
        }

        function findVariationImage() {
            const variation = findVariationBySelection();
            return variation ? variation.image : null;
        }

        function updateMainImageFromVariation() {
            const imageUrl = findVariationImage();
            if (imageUrl) {
                mainImage.style.backgroundImage = 'url("' + imageUrl + '")';
            } else {
                const defaultUrl = mainImage.getAttribute('data-default-image');
                if (defaultUrl) {
                    mainImage.style.backgroundImage = 'url("' + defaultUrl + '")';
                }
            }
        }

        function setAttributeSelect(attributeName, value) {
            onOptionClicked(attributeName, value);
        }

        const sizeOptions = document.querySelectorAll('.size-option');
        sizeOptions.forEach(option => {
            option.addEventListener('click', function () {
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                onOptionClicked(attr, val);
            });
        });

        const colorOptions = document.querySelectorAll('.color-option');
        colorOptions.forEach(option => {
            option.addEventListener('click', function () {
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                onOptionClicked(attr, val);
            });
        });

        const genericOptions = document.querySelectorAll('.generic-option');
        genericOptions.forEach(option => {
            option.addEventListener('click', function () {
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                onOptionClicked(attr, val);
            });
        });

        const finishOptions = document.querySelectorAll('.finish-option');
        finishOptions.forEach(option => {
            option.addEventListener('click', function () {
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                onOptionClicked(attr, val);
            });
        });

        form.querySelectorAll('select.wc-variation-select').forEach(function (select) {
            select.addEventListener('change', function () {
                updateMainImageFromVariation();
                updatePriceFromVariation();
                updateDescriptionFromVariation();
                updateAdditionalInfoFromVariation();
            });
        });

        function updatePriceFromVariation() {
            const priceDisplay = document.querySelector('.product-price-display');
            const variationIdInput = form.querySelector('input[name="variation_id"]');
            const variation = findVariationBySelection();

            if (variationIdInput) {
                variationIdInput.value = variation ? variation.variation_id : '0';
            }

            if (priceDisplay && variation && variation.price) {
                priceDisplay.innerHTML = variation.price;
            } else if (priceDisplay && !variation) {
                priceDisplay.innerHTML = (typeof wt_product_params !== 'undefined') ? wt_product_params.default_price : '';
            }
        }

        function updateDescriptionFromVariation(variationData) {
            const descContainer = document.getElementById('tab-description-content');
            if (!descContainer) return;

            let variation = variationData || findVariationBySelection();
            let desc = '';

            if (variation) {
                if (variation.variation_description && variation.variation_description.trim() !== '') {
                    desc = variation.variation_description;
                } else if (variation.description && variation.description.trim() !== '') {
                    desc = variation.description;
                }
            }

            if (desc) {
                descContainer.innerHTML = desc;
            } else {
                const defaultDesc = descContainer.getAttribute('data-default-description');
                if (defaultDesc) {
                    descContainer.innerHTML = defaultDesc;
                }
            }
        }

        function updateAdditionalInfoFromVariation(variationData) {
            let variation = variationData || findVariationBySelection();
            if (!variation) return;

            // 1. Update Weight
            const weightRow = document.getElementById('attr-row-weight');
            const weightVal = document.getElementById('attr-val-weight');
            if (weightRow && weightVal) {
                const weight = variation.weight || '';
                if (weight && weight.trim() !== '') {
                    weightVal.textContent = weight;
                    weightRow.style.display = '';
                } else {
                    weightRow.style.display = 'none';
                }
            }

            // 2. Update Dimensions
            const dimRow = document.getElementById('attr-row-dimensions');
            const dimVal = document.getElementById('attr-val-dimensions');
            if (dimRow && dimVal) {
                const dimensions = variation.dimensions || '';
                if (dimensions && dimensions.trim() !== '') {
                    dimVal.innerHTML = dimensions;
                    dimRow.style.display = '';
                } else {
                    dimRow.style.display = 'none';
                }
            }

            // 3. Update Attribute exact selected values
            const attrs = variation.attributes || {};
            for (const key in attrs) {
                const cleanKey = key.replace(/^attribute_/, '');
                const valCell = document.getElementById('attr-val-' + cleanKey);
                if (valCell) {
                    const activeBtn = form.querySelector('.generic-option[data-attribute="' + cleanKey + '"].border-primary, .size-option[data-attribute="' + cleanKey + '"].border-primary, .color-option[data-attribute="' + cleanKey + '"].ring-primary');
                    if (activeBtn) {
                        valCell.textContent = activeBtn.getAttribute('data-value-label') || activeBtn.textContent.trim();
                    } else {
                        valCell.textContent = attrs[key];
                    }
                }
            }
        }

        const variationContainer = document.querySelector('.woocommerce-variation');
        if (variationContainer) {
            const observer = new MutationObserver(function (mutations) {
                updatePriceFromVariation();
                updateDescriptionFromVariation();
                updateAdditionalInfoFromVariation();
            });
            observer.observe(variationContainer, { childList: true, subtree: true, characterData: true });
        }

        if (typeof jQuery !== 'undefined') {
            jQuery(document.body).on('found_variation', '.variations_form', function (event, variation) {
                setTimeout(function () {
                    updatePriceFromVariation();
                    updateDescriptionFromVariation(variation);
                    updateAdditionalInfoFromVariation(variation);
                }, 50);
            });

            jQuery(document.body).on('reset_data', '.variations_form', function () {
                const priceDisplay = document.querySelector('.product-price-display');
                if (priceDisplay) {
                    priceDisplay.innerHTML = (typeof wt_product_params !== 'undefined') ? wt_product_params.default_price : '';
                }
                const descContainer = document.getElementById('tab-description-content');
                if (descContainer) {
                    const defaultDesc = descContainer.getAttribute('data-default-description');
                    if (defaultDesc) {
                        descContainer.innerHTML = defaultDesc;
                    }
                }
            });

            jQuery('.variations_form select').on('change', function () {
                setTimeout(function () {
                    updatePriceFromVariation();
                    updateDescriptionFromVariation();
                    updateAdditionalInfoFromVariation();
                }, 50);
            });
        }

        setTimeout(function () {
            const currentSelections = getCurrentSelections();
            const attrKeys = getAttributeKeys();
            const allSelected = attrKeys.length > 0 && attrKeys.every(k => currentSelections[k]);

            if (variationsImageMap.length > 0 && !allSelected) {
                applyVariation(variationsImageMap[0]);
            } else if (Object.keys(currentSelections).length > 0) {
                updateMainImageFromVariation();
                updatePriceFromVariation();
                updateDescriptionFromVariation();
                updateAdditionalInfoFromVariation();
                updateOptionStates();
            } else {
                updateDescriptionFromVariation();
                updateAdditionalInfoFromVariation();
                updateOptionStates();
            }
        }, 150);
    }

    thumbs.forEach(thumb => {
        thumb.addEventListener('click', function () {
            const imageUrl = this.dataset.image;
            if (mainImage && imageUrl) {
                mainImage.style.backgroundImage = 'url("' + imageUrl + '")';
                thumbs.forEach(t => {
                    t.classList.remove('border-primary');
                    t.classList.add('border-transparent');
                });
                this.classList.remove('border-transparent');
                this.classList.add('border-primary');
            }
        });
    });

    setTimeout(function () {
        document.querySelectorAll('.qty-minus').forEach(function(btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const container = this.closest('.flex') || this.parentElement;
                const qtyInput = container ? container.querySelector('.qty-input') : document.querySelector('.qty-input');
                if (!qtyInput) return;
                var current = parseInt(qtyInput.value, 10) || 1;
                var min = parseInt(qtyInput.min, 10) || 1;
                if (current > min) qtyInput.value = current - 1;
            });
        });
        document.querySelectorAll('.qty-plus').forEach(function(btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const container = this.closest('.flex') || this.parentElement;
                const qtyInput = container ? container.querySelector('.qty-input') : document.querySelector('.qty-input');
                if (!qtyInput) return;
                var current = parseInt(qtyInput.value, 10) || 1;
                var max = parseInt(qtyInput.max, 10) || 9999;
                if (current < max) qtyInput.value = current + 1;
            });
        });
    }, 100);

    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    tabButtons.forEach(button => {
        button.addEventListener('click', function () {
            var targetTab = this.dataset.tab;
            tabButtons.forEach(btn => {
                btn.classList.remove('border-primary', 'text-slate-900', 'dark:text-white', 'font-bold');
                btn.classList.add('border-transparent', 'text-slate-500', 'dark:text-slate-400', 'font-medium');
            });
            this.classList.remove('border-transparent', 'text-slate-500', 'dark:text-slate-400', 'font-medium');
            this.classList.add('border-primary', 'text-slate-900', 'dark:text-white', 'font-bold');
            tabContents.forEach(content => content.classList.add('hidden'));
            var targetContent = document.getElementById('tab-' + targetTab);
            if (targetContent) targetContent.classList.remove('hidden');
        });
    });

    (function () {
        var starLinks = document.querySelectorAll('.comment-form-rating p.stars a');
        var ratingSelect = document.querySelector('.comment-form-rating select[name="rating"]');
        var starsP = document.querySelector('.comment-form-rating p.stars');

        if (!starLinks.length || !starsP) return;

        starLinks.forEach(function (star, index) {
            star.addEventListener('mouseenter', function () {
                starLinks.forEach(function (s, i) {
                    s.classList.toggle('active', i <= index);
                });
            });

            star.addEventListener('mouseleave', function () {
                if (!starsP.classList.contains('selected')) {
                    starLinks.forEach(function (s) { s.classList.remove('active'); });
                } else {
                    var val = ratingSelect ? parseInt(ratingSelect.value, 10) : 0;
                    starLinks.forEach(function (s, i) {
                        s.classList.toggle('active', i < val);
                    });
                }
            });

            star.addEventListener('click', function (e) {
                e.preventDefault();
                if (ratingSelect) ratingSelect.value = index + 1;
                starsP.classList.add('selected');
                starLinks.forEach(function (s, i) {
                    s.classList.toggle('active', i <= index);
                });
            });
        });
    })();

    (function() {
        if (window.location.hash === '#tab-reviews') {
            var reviewsTabBtn = document.querySelector('.tab-button[data-tab="reviews"]');
            if (reviewsTabBtn) {
                setTimeout(function() {
                    reviewsTabBtn.click();
                    var reviewsSection = document.getElementById('tab-reviews');
                    if (reviewsSection) {
                        reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }, 100);
            }
        }

        document.querySelectorAll('a[href="#tab-reviews"]').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                var reviewsTabBtn = document.querySelector('.tab-button[data-tab="reviews"]');
                if (reviewsTabBtn) {
                    reviewsTabBtn.click();
                    var reviewsSection = document.getElementById('tab-reviews');
                    if (reviewsSection) {
                        reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
                window.location.hash = '#tab-reviews';
            });
        });
    })();

    // ==========================================
    // Sistema de Reservas - Controlador Modal & Calendario (PRESERVADO PARA USO FUTURO)
    // ==========================================
    /*
    (function initReservaController() {
        const modal = document.getElementById('modal-reserva');
        const openBtns = document.querySelectorAll('.btn-abrir-reserva');
        const closeBtn = document.getElementById('btn-cerrar-reserva');
        const dateInput = document.getElementById('reserva-fecha-input');
        const feedback = document.getElementById('reserva-feedback');
        const confirmBtn = document.getElementById('btn-confirmar-reserva');
        const confirmText = document.getElementById('btn-confirmar-reserva-text');

        if (!modal || !openBtns.length) return;

        let activeForm = null;
        let selectedDateValid = false;
        let validatedDate = '';

        function openModal(form) {
            activeForm = form;
            modal.classList.add('open');
            modal.classList.remove('pointer-events-none');
            document.body.style.overflow = 'hidden';
            if (dateInput) {
                dateInput.focus();
                if (dateInput.value) {
                    checkAvailability(dateInput.value);
                }
            }
        }

        function closeModal() {
            modal.classList.remove('open');
            modal.classList.add('pointer-events-none');
            document.body.style.overflow = '';
        }

        openBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const form = this.closest('form.cart');
                openModal(form);
            });
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                closeModal();
            }
        });

        function checkAvailability(dateStr) {
            if (!dateStr) {
                if (feedback) feedback.classList.add('hidden');
                if (confirmBtn) confirmBtn.disabled = true;
                if (confirmText) confirmText.textContent = 'Elige una fecha para reservar';
                selectedDateValid = false;
                return;
            }

            if (feedback) {
                feedback.classList.remove('hidden');
                feedback.className = 'mb-5 p-3.5 rounded-xl border text-xs bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 flex items-center gap-2';
                feedback.innerHTML = '<svg class="animate-spin h-4 w-4 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Verificando disponibilidad en cocina...</span>';
            }
            if (confirmBtn) confirmBtn.disabled = true;
            selectedDateValid = false;

            const form = activeForm || document.querySelector('form.cart');
            const productIdInput = form ? form.querySelector('input[name="product_id"]') : null;
            const productId = productIdInput ? productIdInput.value : 0;
            const qtyInput = form ? form.querySelector('.qty-input') : null;
            const qty = qtyInput ? (parseInt(qtyInput.value, 10) || 1) : 1;

            const ajaxUrl = (window.wt_reservas_data && window.wt_reservas_data.ajax_url) ? window.wt_reservas_data.ajax_url : '/wp-admin/admin-ajax.php';

            const formData = new FormData();
            formData.append('action', 'wt_check_fecha_disponibilidad');
            formData.append('fecha', dateStr);
            formData.append('product_id', productId);
            formData.append('qty', qty);

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data.disponible) {
                    selectedDateValid = true;
                    validatedDate = dateStr;
                    if (feedback) {
                        feedback.className = 'mb-5 p-3.5 rounded-xl border text-xs bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200';
                        feedback.innerHTML = `
                            <div class="font-bold flex items-center gap-1.5 text-sm">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                <span>${res.data.message}</span>
                            </div>
                            <div class="text-[11px] text-emerald-700/90 dark:text-emerald-300/80 mt-1 pl-5.5">
                                Quedan ${res.data.cupo_libre} cupos libres para este día.
                            </div>
                            ${res.data.warning_cliente ? `<div class="mt-2 p-2 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 rounded border border-amber-200 dark:border-amber-800 text-[11px]">${res.data.warning_cliente}</div>` : ''}
                        `;
                    }
                    if (confirmBtn) confirmBtn.disabled = false;
                    if (confirmText) confirmText.textContent = `Confirmar Reserva para el ${res.data.fecha_formateada}`;
                } else {
                    selectedDateValid = false;
                    const errorMsg = (res.data && res.data.message) ? res.data.message : 'No hay cupos disponibles para esta fecha.';
                    if (feedback) {
                        feedback.className = 'mb-5 p-3.5 rounded-xl border text-xs bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200';
                        feedback.innerHTML = `
                            <div class="font-bold flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                                <span>${errorMsg}</span>
                            </div>
                        `;
                    }
                    if (confirmBtn) confirmBtn.disabled = true;
                    if (confirmText) confirmText.textContent = 'Fecha no disponible';
                }
            })
            .catch(() => {
                if (feedback) {
                    feedback.className = 'mb-5 p-3 rounded-xl border text-xs bg-rose-50 border-rose-200 text-rose-800';
                    feedback.textContent = 'Ocurrió un error al verificar la disponibilidad. Intenta nuevamente.';
                }
                if (confirmBtn) confirmBtn.disabled = true;
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', function() {
                checkAvailability(this.value);
            });
            dateInput.addEventListener('input', function() {
                checkAvailability(this.value);
            });
        }

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function() {
                if (!selectedDateValid || !validatedDate) return;

                const form = activeForm || document.querySelector('form.cart');
                if (!form) return;

                const inputIsReserva = form.querySelector('.input-is-reserva');
                const inputFecha = form.querySelector('.input-fecha-reserva');
                const inputBuyNow = form.querySelector('.input-buy-now');

                if (inputIsReserva) inputIsReserva.value = '1';
                if (inputFecha) inputFecha.value = validatedDate;
                if (inputBuyNow) inputBuyNow.value = '0';

                confirmBtn.disabled = true;
                if (confirmText) confirmText.textContent = 'Añadiendo reserva al carrito...';

                // Submit the form through its add to cart button to trigger WooCommerce variation checks
                const submitBtn = form.querySelector('.single_add_to_cart_button');
                if (submitBtn) {
                    submitBtn.click();
                } else {
                    form.submit();
                }
            });
        }
    })();
    */

    // ==========================================
    // Controlador para "Reservar" Directo a Checkout (Flujo Simplificado sin Modal)
    // ==========================================
    (function initReservaDirectController() {
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-abrir-reserva');
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest('form.cart');
            if (!form) return;

            // Set reserva flags
            const isReservaInput = form.querySelector('.input-is-reserva');
            if (isReservaInput) isReservaInput.value = '1';
            const reservaNowInput = form.querySelector('.input-reserva-now');
            if (reservaNowInput) reservaNowInput.value = '1';

            // Clear buy now flag
            const buyNowInput = form.querySelector('.input-buy-now');
            if (buyNowInput) buyNowInput.value = '0';

            // Check if variable product has variation selected
            const variationIdInput = form.querySelector('input[name="variation_id"]');
            if (variationIdInput && (!variationIdInput.value || variationIdInput.value === '0')) {
                if (typeof toastr !== 'undefined') {
                    toastr.warning('Por favor selecciona las opciones del producto antes de reservar.');
                } else {
                    alert('Por favor selecciona las opciones del producto antes de reservar.');
                }
                const optionsContainer = form.querySelector('.variations, .generic-attribute-container, .size-option');
                if (optionsContainer) {
                    optionsContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            // Visual feedback
            btn.disabled = true;
            btn.innerHTML = '<svg class="animate-spin h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Iniciando reserva...</span>';

            // Submit form to initiate direct checkout in reservation mode
            form.submit();
        });
    })();

    // Controller for "Comprar ahora" (AliExpress Style Buy Now)
    (function initBuyNowController() {
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-comprar-ahora');
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest('form.cart');
            if (!form) return;

            // Set buy now flag
            const buyNowInput = form.querySelector('.input-buy-now');
            if (buyNowInput) buyNowInput.value = '1';

            // Reset reservation flags
            const isReservaInput = form.querySelector('.input-is-reserva');
            const fechaReservaInput = form.querySelector('.input-fecha-reserva');
            if (isReservaInput) isReservaInput.value = '0';
            if (fechaReservaInput) fechaReservaInput.value = '';

            // Check if variable product has variation selected
            const variationIdInput = form.querySelector('input[name="variation_id"]');
            if (variationIdInput && (!variationIdInput.value || variationIdInput.value === '0')) {
                if (typeof toastr !== 'undefined') {
                    toastr.warning('Por favor selecciona las opciones del producto antes de comprar.');
                } else {
                    alert('Por favor selecciona las opciones del producto antes de comprar.');
                }
                const optionsContainer = form.querySelector('.variations, .generic-attribute-container, .size-option');
                if (optionsContainer) {
                    optionsContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            // Visual feedback
            btn.disabled = true;
            btn.innerHTML = '<svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Procesando...</span>';

            // Submit form to initiate direct checkout of this single product
            form.submit();
        });

        // Ensure "Añadir al carrito" resets the buy-now and reserva-now flags on normal clicks
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.single_add_to_cart_button');
            if (!btn) return;

            const form = btn.closest('form.cart');
            if (!form) return;

            const buyNowInput = form.querySelector('.input-buy-now');
            if (buyNowInput) buyNowInput.value = '0';
            const reservaNowInput = form.querySelector('.input-reserva-now');
            if (reservaNowInput) reservaNowInput.value = '0';
            const isReservaInput = form.querySelector('.input-is-reserva');
            if (isReservaInput) isReservaInput.value = '0';
            const fechaReservaInput = form.querySelector('.input-fecha-reserva');
            if (fechaReservaInput) fechaReservaInput.value = '';
        });
    })();
});
