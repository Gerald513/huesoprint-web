jQuery(document).ready(function($) {

    // Manejar envío del formulario AJAX de subida de comprobante
    $(document).on('submit', '.mi-pago-ajax-upload-form', function(e) {
        e.preventDefault();

        var $form = $(this);
        var orderId = $form.data('order-id');
        var $btn = $form.find('.btn-submit-receipt');
        var $status = $form.find('.mi-pago-upload-status');
        var fileInput = $form.find('input[name="mi_pago_receipt_file"]')[0];

        if (!fileInput.files || !fileInput.files[0]) {
            alert('Por favor selecciona el archivo de tu comprobante.');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'mi_pago_upload_receipt');
        formData.append('nonce', miPagoData.nonce);
        formData.append('order_id', orderId);
        formData.append('reference', $form.find('input[name="mi_pago_reference"]').val() || '');
        formData.append('bank_origin', $form.find('input[name="mi_pago_bank_origin"]').val() || '');
        formData.append('destination_bank', $form.find('[name="mi_pago_destination_bank"]').val() || '');
        formData.append('receipt_file', fileInput.files[0]);

        $btn.prop('disabled', true).html('<span>⏳</span> Subiendo comprobante...');
        $status.hide().removeClass('error success');

        $.ajax({
            url: miPagoData.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $status.text(response.data.message).css('color', '#16a34a').fadeIn();
                    setTimeout(function() {
                        location.reload();
                    }, 1200);
                } else {
                    $status.text('⚠️ ' + (response.data.message || 'Error al subir comprobante.')).css('color', '#dc2626').fadeIn();
                    $btn.prop('disabled', false).html('<span>📤</span> Enviar Comprobante para Verificación');
                }
            },
            error: function() {
                $status.text('⚠️ Error de conexión con el servidor. Inténtalo nuevamente.').css('color', '#dc2626').fadeIn();
                $btn.prop('disabled', false).html('<span>📤</span> Enviar Comprobante para Verificación');
            }
        });
    });

    // Actualizar nombre del archivo seleccionado en uploader de Thank You / Mi Cuenta
    $(document).on('change', 'input[name="mi_pago_receipt_file"]', function() {
        var $container = $(this).closest('form');
        var $text = $container.find('.file-chosen-text');
        if (this.files && this.files[0]) {
            $text.html('✅ <strong>' + this.files[0].name + '</strong> (' + (this.files[0].size / (1024 * 1024)).toFixed(2) + ' MB)');
        }
    });

    // Botón para copiar cuenta o ID bancario al portapapeles
    $(document).on('click', '.btn-copy-data', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var text = $(this).attr('data-copy');
        var $btn = $(this);
        var origText = $btn.text();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                $btn.text('✅ ¡Copiado!');
                setTimeout(function() { $btn.text(origText); }, 2000);
            });
        } else {
            var $temp = $('<input>');
            $('body').append($temp);
            $temp.val(text).select();
            document.execCommand('copy');
            $temp.remove();
            $btn.text('✅ ¡Copiado!');
            setTimeout(function() { $btn.text(origText); }, 2000);
        }
    });

    // Selección interactiva de tarjeta de banco en Checkout
    $(document).on('change', 'input[name="mi_pago_destination_bank"]', function() {
        $('.mi-pago-account-card').removeClass('is-selected').find('.selected-badge').hide();
        var $selectedCard = $(this).closest('.mi-pago-account-card');
        $selectedCard.addClass('is-selected').find('.selected-badge').show();
    });

    // Asegurar que el form de checkout tenga enctype multipart
    if ($('form.checkout').length) {
        $('form.checkout').attr('enctype', 'multipart/form-data');
    }
});
