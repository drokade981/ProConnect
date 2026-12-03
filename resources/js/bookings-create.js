import $ from 'jquery';

$(function () {
    const $bookingForm = $('#booking-checkout-form');
    if (!$bookingForm.length) {
        return;
    }

    const quoteUrl = $bookingForm.data('quote-url');
    const $serviceInput = $('#book_service_id');
    const $qtyInput = $('#book_quantity');
    const $addressSelect = $('#book_address_id');
    const $citySelect = $('#book_city_id');
    const $newAddressBox = $('#new-address-fields');
    const $useCreditsCheckbox = $('#use_credits');

    function refreshQuote() {
        const serviceId = $serviceInput.val();
        if (!serviceId || !quoteUrl) {
            return;
        }

        const $selectedOpt = $addressSelect.find('option:selected');
        const cityId = ($addressSelect.length && $addressSelect.val() && $selectedOpt.data('cityId'))
            ? $selectedOpt.data('cityId')
            : ($citySelect.val() || '');

        $.ajax({
            url: quoteUrl,
            method: 'GET',
            dataType: 'json',
            headers: { Accept: 'application/json' },
            data: {
                service_id: serviceId,
                quantity: $qtyInput.val() || 1,
                city_id: cityId,
                use_credits: $useCreditsCheckbox.length && $useCreditsCheckbox.is(':checked') ? '1' : '0',
            },
        }).done(function (data) {
            if (!data || !data.quote) {
                return;
            }

            const q = data.quote;
            $('#quote-service-name').text(q.service_name);
            $('#quote-qty-label').text(q.quantity);
            $('#quote-subtotal').text(`₹${Number(q.subtotal).toFixed(2)}`);
            $('#quote-tax').text(`₹${Number(q.tax).toFixed(2)}`);

            const $discountRow = $('#quote-discount-row');
            if ($discountRow.length) {
                const discountVal = Number(q.discount || 0);
                $discountRow.toggleClass('hidden', discountVal <= 0);
                $('#quote-credits-label').text(q.credits_applied || 0);
                $('#quote-discount').text(`-₹${discountVal.toFixed(2)}`);
            }

            $('#quote-total').text(`₹${Number(q.total).toFixed(2)}`);
        });
    }

    $('.js-select-service').on('click', function () {
        const $btn = $(this);
        $('.js-select-service')
            .removeClass('border-indigo-600 ring-2 ring-indigo-200')
            .addClass('border-gray-200');

        $btn.removeClass('border-gray-200')
            .addClass('border-indigo-600 ring-2 ring-indigo-200');

        $serviceInput.val($btn.data('service-id'));
        refreshQuote();
    });

    $qtyInput.on('change', refreshQuote);
    $citySelect.on('change', refreshQuote);
    $useCreditsCheckbox.on('change', refreshQuote);

    $addressSelect.on('change', function () {
        if ($newAddressBox.length) {
            $newAddressBox.toggleClass('hidden', Boolean($(this).val()));
        }
        refreshQuote();
    });
});
