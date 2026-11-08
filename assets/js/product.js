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

        function updateOptionStates() {
            const colorOptions = document.querySelectorAll('.color-option');
            if (colorOptions.length > 0) {
                const colorAttr = colorOptions[0].getAttribute('data-attribute');
                const colorSelectName = 'attribute_' + (colorAttr.startsWith('attribute_') ? colorAttr.substring(10) : colorAttr);
                const validColors = getValidValuesForAttribute(colorSelectName);

                colorOptions.forEach(opt => {
                    const optValue = normalizeForComparison(opt.getAttribute('data-value'));
                    const isValid = validColors.has(optValue) || validColors.size === 0;
                    opt.disabled = !isValid;
                    opt.style.opacity = isValid ? '1' : '0.5';
                    opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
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
                    opt.disabled = !isValid;
                    opt.style.opacity = isValid ? '1' : '0.5';
                    opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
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
                    opt.disabled = !isValid;
                    opt.style.opacity = isValid ? '1' : '0.5';
                    opt.style.cursor = isValid ? 'pointer' : 'not-allowed';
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
            let selectName = attributeName;
            if (!selectName.startsWith('attribute_')) {
                selectName = 'attribute_' + selectName;
            }
            const select = form.querySelector('select[name="' + selectName + '"]');
            if (select && value) {
                const optionExists = Array.from(select.options).some(opt => opt.value === value);
                if (!optionExists) {
                    console.warn('Value "' + value + '" not found in select "' + selectName + '".');
                }
                select.value = value;

                if (typeof jQuery !== 'undefined') {
                    jQuery(select).trigger('change');
                } else {
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            setTimeout(function () {
                updateMainImageFromVariation();
                updatePriceFromVariation();
                updateDescriptionFromVariation();
            }, 200);
        }

        const sizeOptions = document.querySelectorAll('.size-option');
        const sizeLabel = document.querySelector('.size-selected-label');
        sizeOptions.forEach(option => {
            option.addEventListener('click', function () {
                if (this.disabled) return;
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                const label = this.getAttribute('data-value-label') || val;
                sizeOptions.forEach(opt => {
                    opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                });
                this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                if (sizeLabel) sizeLabel.textContent = label;
                setAttributeSelect(attr, val);
                setTimeout(updateOptionStates, 250);
            });
        });

        const colorOptions = document.querySelectorAll('.color-option');
        const colorLabel = document.querySelector('.color-selected-label');
        colorOptions.forEach(option => {
            option.addEventListener('click', function () {
                if (this.disabled) return;
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                const label = this.getAttribute('data-value-label') || val;
                colorOptions.forEach(opt => {
                    opt.classList.remove('ring-primary');
                    opt.classList.add('ring-transparent');
                });
                this.classList.remove('ring-transparent');
                this.classList.add('ring-primary');
                if (colorLabel) colorLabel.textContent = label;
                setAttributeSelect(attr, val);
                setTimeout(updateOptionStates, 250);
            });
        });

        const genericOptions = document.querySelectorAll('.generic-option');
        genericOptions.forEach(option => {
            option.addEventListener('click', function () {
                if (this.disabled) return;
                const container = this.closest('.generic-attribute-container');
                const labelElement = container.querySelector('.generic-selected-label');
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                const label = this.getAttribute('data-value-label') || val;
                
                container.querySelectorAll('.generic-option').forEach(opt => {
                    opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                });
                
                this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                
                if (labelElement) labelElement.textContent = label;
                
                setAttributeSelect(attr, val);
                setTimeout(updateOptionStates, 250);
            });
        });

        const finishOptions = document.querySelectorAll('.finish-option');
        finishOptions.forEach(option => {
            option.addEventListener('click', function () {
                const attr = this.getAttribute('data-attribute');
                const val = this.getAttribute('data-value');
                finishOptions.forEach(opt => {
                    opt.classList.remove('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                    opt.classList.add('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                });
                this.classList.remove('border-slate-200', 'dark:border-slate-800', 'text-slate-700', 'dark:text-slate-300', 'font-medium');
                this.classList.add('border-primary', 'bg-primary/5', 'text-primary', 'font-bold');
                setAttributeSelect(attr, val);
            });
        });

        form.querySelectorAll('select.wc-variation-select').forEach(function (select) {
            select.addEventListener('change', function () {
                updateMainImageFromVariation();
                updatePriceFromVariation();
                updateDescriptionFromVariation();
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

        const variationContainer = document.querySelector('.woocommerce-variation');
        if (variationContainer) {
            const observer = new MutationObserver(function (mutations) {
                updatePriceFromVariation();
                updateDescriptionFromVariation();
            });
            observer.observe(variationContainer, { childList: true, subtree: true, characterData: true });
        }

        if (typeof jQuery !== 'undefined') {
            jQuery(document.body).on('found_variation', '.variations_form', function (event, variation) {
                setTimeout(function () {
                    updatePriceFromVariation();
                    updateDescriptionFromVariation(variation);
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
                }, 50);
            });
        }

        setTimeout(function () {
            const currentSelections = getCurrentSelections();
            if (variationsImageMap.length > 0 && Object.keys(currentSelections).length === 0) {
                const firstColorBtn = form.querySelector('.color-option');
                const firstSizeBtn = form.querySelector('.size-option');

                if (firstColorBtn && !firstColorBtn.disabled) {
                    const attr = firstColorBtn.getAttribute('data-attribute');
                    const val = firstColorBtn.getAttribute('data-value');
                    if (attr && val) {
                        setAttributeSelect(attr, val);
                    }
                }
                else if (firstSizeBtn && !firstSizeBtn.disabled) {
                    const attr = firstSizeBtn.getAttribute('data-attribute');
                    const val = firstSizeBtn.getAttribute('data-value');
                    if (attr && val) {
                        setAttributeSelect(attr, val);
                    }
                }
            } else if (Object.keys(currentSelections).length > 0) {
                updateMainImageFromVariation();
                updateDescriptionFromVariation();
            }
            updateDescriptionFromVariation();
            updateOptionStates();
        }, 200);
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
        const qtyInput = document.querySelector('.qty-input');
        const qtyMinus = document.querySelector('.qty-minus');
        const qtyPlus = document.querySelector('.qty-plus');
        if (qtyInput && qtyMinus && qtyPlus) {
            qtyMinus.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var current = parseInt(qtyInput.value, 10) || 1;
                var min = parseInt(qtyInput.min, 10) || 1;
                if (current > min) qtyInput.value = current - 1;
            });
            qtyPlus.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var current = parseInt(qtyInput.value, 10) || 1;
                var max = parseInt(qtyInput.max, 10) || 9999;
                if (current < max) qtyInput.value = current + 1;
            });
        }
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
});
