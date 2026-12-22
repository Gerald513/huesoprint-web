(function ($) {
    'use strict';

    $(document).ready(function () {
        // Abrir pestaña según el hash de la URL (#orders, #products, #staff)
        function activateTabFromHash() {
            var hash = (window.location.hash || '').replace('#', '');
            if (hash && $('.apdi-tab-btn[data-tab="' + hash + '"]').length) {
                $('.apdi-tab-btn').removeClass('active');
                $('.apdi-tab-btn[data-tab="' + hash + '"]').addClass('active');
                $('.apdi-tab-panel').removeClass('active');
                $('#apdi-tab-' + hash).addClass('active');
            }
        }
        activateTabFromHash();
        $(window).on('hashchange', activateTabFromHash);

        // Cambio de pestañas
        $('.apdi-tab-btn').on('click', function () {
            var tab = $(this).data('tab');
            $('.apdi-tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.apdi-tab-panel').removeClass('active');
            $('#apdi-tab-' + tab).addClass('active');
        });

        // Cambiar estado de pedido (con confirmación anti-error)
        $('.apdi-btn-status').on('click', function () {
            var btn = $(this);
            var orderId = btn.data('order-id');
            var status = btn.data('status');
            if (!confirm('¿Confirmas cambiar el estado del pedido #' + orderId + '?')) return;

            btn.prop('disabled', true);
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_update_order_status',
                nonce: apdiPortalData.nonce,
                order_id: orderId,
                status: status
            }, function (res) {
                if (res.success) {
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error al actualizar');
                    btn.prop('disabled', false);
                }
            });
        });

        // Fijar precio de cotización
        $('.apdi-btn-set-quote').on('click', function () {
            var btn = $(this);
            var card = btn.closest('.apdi-quote-inline');
            var orderId = btn.data('order-id');
            var price = card.find('.apdi-quote-price-input').val();
            var notes = card.find('.apdi-quote-notes-input').val();

            if (!price || parseFloat(price) <= 0) {
                alert('Ingresa un precio válido mayor a 0.');
                return;
            }
            if (!confirm('¿Confirmas aprobar la cotización del pedido #' + orderId + ' por RD$' + price + '?')) return;

            btn.prop('disabled', true);
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_set_quote_price',
                nonce: apdiPortalData.nonce,
                order_id: orderId,
                price: price,
                notes: notes
            }, function (res) {
                if (res.success) {
                    alert(res.data.message);
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error al cotizar');
                    btn.prop('disabled', false);
                }
            });
        });

        // Aprobar pago por transferencia
        $('.apdi-btn-approve-pay').on('click', function () {
            var btn = $(this);
            var orderId = btn.data('order-id');
            if (!confirm('¿Confirmas que verificaste el comprobante y el dinero cayó en banco para el pedido #' + orderId + '?')) return;

            btn.prop('disabled', true);
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_approve_payment',
                nonce: apdiPortalData.nonce,
                order_id: orderId
            }, function (res) {
                if (res.success) {
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error al aprobar pago');
                    btn.prop('disabled', false);
                }
            });
        });

        // Buscador instantáneo de pedidos en el Portal
        $('#apdi-order-search').on('input', function () {
            var q = ($(this).val() || '').toLowerCase().trim();
            $('#apdi-orders-list .apdi-order-card').each(function () {
                var card = $(this);
                var text = (String(card.data('search') || '') + ' ' + card.text()).toLowerCase();
                card.toggle(!q || text.indexOf(q) !== -1);
            });
        });

        // Buscador y filtro instantáneo de productos en el Portal
        function filterPortalProducts() {
            var q = ($('#apdi-product-search').val() || '').toLowerCase().trim();
            var f = $('#apdi-product-filter').val() || 'all';

            $('#apdi-products-table .apdi-prod-row').each(function () {
                var row = $(this);
                var name = String(row.data('name') || '');
                var status = String(row.data('status') || '');
                var isSale = String(row.data('sale') || '0');

                var matchText = (!q || name.indexOf(q) !== -1);
                var matchFilter = true;
                if (f === 'publish') matchFilter = (status === 'publish');
                else if (f === 'draft') matchFilter = (status === 'draft');
                else if (f === 'sale') matchFilter = (isSale === '1');

                row.toggle(matchText && matchFilter);
            });
        }
        $('#apdi-product-search').on('input', filterPortalProducts);
        $('#apdi-product-filter').on('change', filterPortalProducts);

        // Productos: Nuevo / Editar
        $('#apdi-btn-new-product').on('click', function () {
            $('#apdi-prod-id').val(0);
            $('#apdi-product-form')[0].reset();
            $('#apdi-product-form').slideDown();
        });

        $('#apdi-btn-cancel-product').on('click', function () {
            $('#apdi-product-form').slideUp();
        });

        $('.apdi-btn-edit-prod').on('click', function () {
            var b = $(this);
            $('#apdi-prod-id').val(b.data('id'));
            $('#apdi-prod-name').val(b.data('name'));
            $('#apdi-prod-regular').val(b.data('regular'));
            $('#apdi-prod-sale').val(b.data('sale'));
            $('#apdi-prod-unit').val(b.data('unit'));
            $('#apdi-prod-status').val(b.data('status'));
            $('#apdi-prod-desc').val(b.data('desc'));
            $('#apdi-prod-quote').prop('checked', b.data('quote') == 1);
            $('#apdi-prod-require-art').prop('checked', b.data('req-art') == 1);
            $('#apdi-prod-vector').prop('checked', b.data('vector') == 1);
            $('#apdi-product-form').slideDown();
            $('html, body').animate({ scrollTop: $('#apdi-product-form').offset().top - 100 }, 250);
        });

        $('#apdi-product-form').on('submit', function (e) {
            e.preventDefault();
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_save_product',
                nonce: apdiPortalData.nonce,
                product_id: $('#apdi-prod-id').val(),
                name: $('#apdi-prod-name').val(),
                regular_price: $('#apdi-prod-regular').val(),
                sale_price: $('#apdi-prod-sale').val(),
                price_unit: $('#apdi-prod-unit').val(),
                status: $('#apdi-prod-status').val(),
                short_desc: $('#apdi-prod-desc').val(),
                quote_mode: $('#apdi-prod-quote').is(':checked') ? 1 : 0,
                require_art: $('#apdi-prod-require-art').is(':checked') ? 1 : 0,
                enable_vector: $('#apdi-prod-vector').is(':checked') ? 1 : 0
            }, function (res) {
                if (res.success) {
                    alert(res.data.message);
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error al guardar producto');
                }
            });
        });

        // Empleados: Crear y Desactivar
        $('#apdi-staff-form').on('submit', function (e) {
            e.preventDefault();
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_create_staff',
                nonce: apdiPortalData.nonce,
                display_name: $('#apdi-staff-name').val(),
                username: $('#apdi-staff-user').val(),
                email: $('#apdi-staff-email').val(),
                password: $('#apdi-staff-pass').val(),
                role: $('#apdi-staff-role').val()
            }, function (res) {
                if (res.success) {
                    alert(res.data.message);
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error al crear empleado');
                }
            });
        });

        $('.apdi-btn-toggle-staff').on('click', function () {
            var uid = $(this).data('user-id');
            if (!confirm('¿Seguro que deseas desactivar el acceso de este empleado al portal?')) return;
            $.post(apdiPortalData.ajax_url, {
                action: 'apdi_toggle_staff',
                nonce: apdiPortalData.nonce,
                user_id: uid,
                state: 'disable'
            }, function (res) {
                if (res.success) {
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Error');
                }
            });
        });
    });
})(jQuery);
