import $ from 'jquery';

$(function () {
    const $bookingForm = $('#booking-checkout-form');
    if (!$bookingForm.length) {
        return;
    }

    const quoteUrl = $bookingForm.data('quote-url');
    const creditBalance = Number($bookingForm.attr('data-credit-balance') || 0);
    const maxCredits = Number($bookingForm.attr('data-max-credits') || 0);
    const $serviceInput = $('#book_service_id');
    const $qtyInput = $('#book_quantity');
    const $addressSelect = $('#book_address_id');
    const $citySelect = $('#book_city_id');
    const $newAddressBox = $('#new-address-fields');
    const $useCreditsCheckbox = $('#use_credits');

    let activeQuoteRequest = null;
    let quoteRequestSeq = 0;

    function getSelectedCityId() {
        const $selectedOpt = $addressSelect.find('option:selected');
        return ($addressSelect.length && $addressSelect.val() && $selectedOpt.data('cityId'))
            ? String($selectedOpt.data('cityId'))
            : String($citySelect.val() || '');
    }

    function applyQuote(q) {
        if (!q) return;
        if (q.service_name) {
            $('#quote-service-name').text(q.service_name);
        }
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
    }

    function updateInstantQuote($btn) {
        const serviceId = $serviceInput.val();
        const $targetBtn = $btn && $btn.length ? $btn : $(`.js-select-service[data-service-id="${serviceId}"]`);
        if (!$targetBtn.length) return;

        let unitPrice = Number($targetBtn.attr('data-base-price') || 499);
        const cityId = getSelectedCityId();
        const rawCityPrices = $targetBtn.attr('data-city-prices');
        if (cityId && rawCityPrices) {
            try {
                const cityPrices = JSON.parse(rawCityPrices);
                if (cityPrices && Object.prototype.hasOwnProperty.call(cityPrices, cityId)) {
                    unitPrice = Number(cityPrices[cityId]);
                }
            } catch (e) {
                // Ignore malformed JSON
            }
        }

        const qty = Math.max(1, Number($qtyInput.val() || 1));
        const subtotal = Math.round(unitPrice * qty * 100) / 100;
        const tax = Math.round(subtotal * 0.18 * 100) / 100;
        const grossTotal = Math.round((subtotal + tax) * 100) / 100;

        const useCredits = $useCreditsCheckbox.length && $useCreditsCheckbox.is(':checked');
        const appliedCredits = useCredits
            ? Math.min(maxCredits, creditBalance, Math.floor(grossTotal))
            : 0;

        const discount = appliedCredits;
        const total = Math.max(0, Math.round((grossTotal - discount) * 100) / 100);

        applyQuote({
            service_name: $targetBtn.find('h4').text().trim(),
            quantity: qty,
            subtotal: subtotal,
            tax: tax,
            discount: discount,
            credits_applied: appliedCredits,
            total: total,
        });
    }

    function refreshQuote($clickedBtn) {
        const serviceId = $serviceInput.val();
        if (!serviceId) {
            return;
        }

        // Update UI immediately (0ms) so rapid clicking never feels slow
        updateInstantQuote($clickedBtn);

        if (!quoteUrl) {
            return;
        }

        const cityId = getSelectedCityId();

        if (activeQuoteRequest && activeQuoteRequest.readyState !== 4) {
            activeQuoteRequest.abort();
        }

        const currentSeq = ++quoteRequestSeq;

        activeQuoteRequest = $.ajax({
            url: quoteUrl,
            method: 'GET',
            dataType: 'json',
            cache: false,
            headers: { Accept: 'application/json' },
            data: {
                service_id: serviceId,
                quantity: $qtyInput.val() || 1,
                city_id: cityId,
                use_credits: $useCreditsCheckbox.length && $useCreditsCheckbox.is(':checked') ? '1' : '0',
            },
        }).done(function (data) {
            if (currentSeq !== quoteRequestSeq || !data || !data.quote) {
                return;
            }
            applyQuote(data.quote);
        });
    }

    $(document).on('click', '.js-select-service', function () {
        const $btn = $(this);
        $('.js-select-service')
            .removeClass('border-indigo-600 ring-2 ring-indigo-200')
            .addClass('border-gray-200');

        $btn.removeClass('border-gray-200')
            .addClass('border-indigo-600 ring-2 ring-indigo-200');

        $serviceInput.val($btn.attr('data-service-id'));
        refreshQuote($btn);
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
