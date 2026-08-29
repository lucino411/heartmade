/**
 * Global Quantity Buttons Logic
 */
jQuery(function ($) {
    $(document).on('click', '.quantity button', function () {
        var $button = $(this),
            $qty = $button.siblings('.qty'),
            currentVal = parseFloat($qty.val()),
            max = parseFloat($qty.attr('max')),
            min = parseFloat($qty.attr('min')),
            step = $qty.attr('step');

        if (!currentVal || currentVal === '' || isNaN(currentVal)) currentVal = 0;
        if (max === '' || isNaN(max)) max = '';
        if (min === '' || isNaN(min)) min = 0;
        if (step === 'any' || step === '' || step === undefined || isNaN(parseFloat(step))) step = 1;

        if ($button.is('.plus')) {
            if (max && (currentVal >= max)) {
                $qty.val(max);
            } else {
                $qty.val(currentVal + parseFloat(step));
            }
        } else {
            if (min && (currentVal <= min)) {
                $qty.val(min);
            } else if (currentVal > 0) {
                $qty.val(currentVal - parseFloat(step));
            }
        }

        $qty.trigger('change');
    });
});
