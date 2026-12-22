jQuery(document).ready(function ($) {
    // ============================================
    // 1. Calculadora General / Shortcode
    // ============================================
    var $calc = $('#mi-imprenta-calculator');
    if ($calc.length) {
        var $width = $('#calc-width');
        var $height = $('#calc-height');
        var $preset = $('#calc-preset');
        var $material = $('#calc-material');
        var $sides = $('#calc-sides');
        var $finish = $('#calc-finish');
        var $quantity = $('#calc-quantity');
        var $totalDisplay = $('#calc-total-display');
        var $unitDisplay = $('#calc-unit-display');
        var $discountTag = $('#calc-discount-tag');
        var $btnWhatsapp = $('#btn-request-quote');

        $preset.on('change', function () {
            var val = $(this).val();
            if (val === 'custom') return;

            var parts = val.split('x');
            if (parts.length === 2) {
                $width.val(parts[0]);
                $height.val(parts[1]);
                calculate();
            }
        });

        $('.btn-qty').on('click', function () {
            $('.btn-qty').removeClass('active');
            $(this).addClass('active');
            $quantity.val($(this).data('qty'));
            calculate();
        });

        $calc.on('input change', 'input, select', function () {
            if ($(this).attr('id') === 'calc-width' || $(this).attr('id') === 'calc-height') {
                $preset.val('custom');
            }
            calculate();
        });

        function calculate() {
            var data = {
                action: 'mi_imprenta_calculate',
                nonce: typeof miImprentaData !== 'undefined' ? miImprentaData.nonce : '',
                width: parseFloat($width.val()) || 0,
                height: parseFloat($height.val()) || 0,
                quantity: parseInt($quantity.val(), 10) || 1,
                material: $material.val(),
                sides: $sides.val(),
                finish: $finish.val()
            };

            $.post(miImprentaData.ajax_url, data, function (response) {
                if (response.success) {
                    var d = response.data;
                    $totalDisplay.text(d.currency + d.total);
                    $unitDisplay.text('Costo por unidad: ' + d.currency + d.unit_price);

                    if (d.discount_pct > 0) {
                        $discountTag.text('Descuento de volumen: ' + d.discount_pct + '% OFF').show();
                    } else {
                        $discountTag.hide();
                    }
                }
            });
        }

        $btnWhatsapp.on('click', function (e) {
            e.preventDefault();
            var matName = $material.find('option:selected').text();
            var finName = $finish.find('option:selected').text();
            var sidesText = $sides.find('option:selected').text();

            var msg = '¡Hola! Quisiera solicitar un presupuesto de imprenta:\n' +
                '• Tamaño: ' + $width.val() + ' x ' + $height.val() + ' cm\n' +
                '• Cantidad: ' + $quantity.val() + ' unidades\n' +
                '• Material: ' + matName + '\n' +
                '• Impresión: ' + sidesText + '\n' +
                '• Acabado: ' + finName + '\n' +
                '• Total Estimado: ' + $totalDisplay.text();

            var url = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(msg);
            window.open(url, '_blank');
        });

        calculate();
    }

    // ============================================
    // 2. Subida de Archivos y Calidad (WooCommerce: Simple y Variable)
    // ============================================
    var $uploader = $('.mi-imprenta-uploader-wrapper');
    if ($uploader.length) {
        var $dropzone   = $('#mi-imprenta-dropzone');
        var $fileInput  = $('#mi_imprenta_artwork_file');
        var $prompt     = $dropzone.find('.dropzone-prompt');
        var $fileInfo   = $dropzone.find('.dropzone-file-info');
        var $extBadge   = $('#dropzone-ext-badge');
        var $fileName   = $('#dropzone-filename');
        var $fileSize   = $('#dropzone-filesize');
        var $btnRemove  = $('#btn-remove-artwork');
        var $qualityBox = $('#quality-assessment-box');
        var $statusBadge= $('#quality-status-badge');
        var $detailsText= $('#quality-details-text');

        var maxMb  = parseFloat($uploader.data('max-mb')) || 100;
        var minDpi = $uploader.data('min-dpi');

        // Drag & Drop visual
        $dropzone.on('dragover dragenter', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.addClass('dragover');
        });

        $dropzone.on('dragleave dragend drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.removeClass('dragover');
        });

        // Cambio de archivo seleccionado
        $fileInput.on('change', function () {
            if (this.files && this.files[0]) {
                processFile(this.files[0]);
            }
        });

        function processFile(file) {
            var name = file.name;
            var sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            var ext = name.split('.').pop().toUpperCase();

            $fileName.text(name);
            $fileSize.text(sizeMb + ' MB');
            $extBadge.text(ext);

            $prompt.hide();
            $fileInfo.show();

            // Validación de peso máximo
            if (parseFloat(sizeMb) > maxMb) {
                var site = (typeof miImprentaData !== 'undefined' && miImprentaData.site_name) ? miImprentaData.site_name : 'Miweb';
                showQuality('danger', '🔴 Archivo demasiado pesado (' + sizeMb + ' MB)', 'El límite permitido por ' + site + ' es de ' + maxMb + ' MB.');
                return;
            }

            // Análisis de formato y calidad
            if (['PDF', 'AI', 'EPS', 'PSD'].indexOf(ext) !== -1) {
                showQuality('success', '🟢 Formato de Diseño Profesional (' + ext + ')', 'Archivo vectorial / diseño recibido. Se procesará a máxima calidad en RIP de imprenta.');
            } else if (['JPG', 'JPEG', 'PNG', 'TIFF', 'TIF'].indexOf(ext) !== -1) {
                // Leer dimensiones de imagen en memoria para calcular calidad
                var reader = new FileReader();
                reader.onload = function (e) {
                    var img = new Image();
                    img.onload = function () {
                        var w = img.naturalWidth;
                        var h = img.naturalHeight;
                        var megapixels = ((w * h) / 1000000).toFixed(1);

                        if (w >= 2400 || h >= 2400) {
                            showQuality('success', '🟢 Alta Resolución (' + w + ' x ' + h + ' px - ' + megapixels + ' MP)', 'Resolución óptima para impresión nítida a 300 DPI.');
                        } else if (w >= 1200 || h >= 1200) {
                            showQuality('warning', '🟡 Resolución Media (' + w + ' x ' + h + ' px)', 'Calidad apta para formatos medianos o visión a distancia.');
                        } else {
                            showQuality('danger', '🔴 Resolución Baja (' + w + ' x ' + h + ' px)', 'Atención: Esta imagen tiene pocos píxeles y podría salir pixelada al imprimir.');
                        }
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            } else if (ext === 'ZIP' || ext === 'RAR') {
                showQuality('success', '📦 Paquete Comprimido (' + ext + ')', 'Contiene fuentes y artes para producción.');
            } else {
                showQuality('warning', '📄 Formato recibido', 'El archivo será revisado manualmente antes de imprimir.');
            }
        }

        function showQuality(type, status, details) {
            $qualityBox.removeClass('warning danger').show();
            if (type === 'warning') $qualityBox.addClass('warning');
            if (type === 'danger') $qualityBox.addClass('danger');

            $statusBadge.text(status);
            $detailsText.text(details);
        }

        // Eliminar archivo
        $btnRemove.on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $fileInput.val('');
            $fileInfo.hide();
            $prompt.show();
            $qualityBox.hide();
        });

        // Limpiar errores visuales al cambiar el archivo
        $fileInput.on('change', function () {
            $('#dropzone-error-msg').remove();
            $dropzone.removeClass('dropzone-error');
        });

        // 3. Biblioteca de Diseños Guardados del Cliente
        $(document).on('click', '#btn-toggle-saved-library', function (e) {
            e.preventDefault();
            var $drawer = $('#mi-saved-designs-drawer');
            if ($drawer.length) {
                if ($drawer.is(':visible')) {
                    $drawer.slideUp(180);
                } else {
                    $drawer.slideDown(180);
                }
            }
        });

        // Seleccionar un chip de diseño guardado
        $(document).on('click', '.mi-saved-chip', function (e) {
            e.preventDefault();
            var $chip  = $(this);
            var itemId = $chip.data('item-id') || $chip.attr('data-item-id');
            var name   = $chip.data('name') || $chip.attr('data-name');
            var format = $chip.data('format') || $chip.attr('data-format');
            var size   = $chip.data('size') || $chip.attr('data-size');
            var order  = $chip.data('order') || $chip.attr('data-order');

            $('#mi_imprenta_saved_design_id').val(itemId);
            $('#active-saved-name').text(name);
            $('#active-saved-details').html('Formato: <strong>' + format + '</strong> · Peso: ' + size + ' · Pedido anterior: #' + order);
            $('#mi-imprenta-active-saved-banner').fadeIn(200).css('display', 'flex');
            $('#mi-imprenta-dropzone').hide();
            $('#mi-saved-designs-drawer').slideUp(150);

            // Limpiar errores y archivo subido local
            $fileInput.val('');
            $fileInfo.hide();
            $prompt.show();
            $qualityBox.hide();
            $('#dropzone-error-msg').remove();
            $dropzone.removeClass('dropzone-error');
        });

        // Abrir selector de diseños para cambiar a otro
        $(document).on('click', '#btn-change-to-another', function (e) {
            e.preventDefault();
            var $drawer = $('#mi-saved-designs-drawer');
            if ($drawer.length) {
                $drawer.slideDown(200);
                if ($drawer.offset()) {
                    $('html, body').animate({
                        scrollTop: $drawer.offset().top - 100
                    }, 250);
                }
            }
        });

        // Cancelar diseño guardado para subir uno nuevo
        $(document).on('click', '#btn-cancel-saved-design', function (e) {
            e.preventDefault();
            $('#mi_imprenta_saved_design_id').val('');
            $('#mi-imprenta-active-saved-banner').hide();
            $('#mi-imprenta-dropzone').fadeIn(200);

            if (window.history && window.history.replaceState) {
                var cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
            }
        });

        // Asegurar que el form.cart tenga multipart/form-data y soporte envío directo
        var $form = $dropzone.closest('form.cart');
        if (!$form.length) {
            $form = $('form.cart');
        }

        if ($form.length) {
            $form.attr('enctype', 'multipart/form-data');

            // Interceptar click del botón para garantizar que los datos y el archivo se envíen
            $form.on('click', '.single_add_to_cart_button', function (e) {
                var $btn = $(this);
                var isRequired = $fileInput.attr('data-required') === '1';
                var hasSavedId = $('#mi_imprenta_saved_design_id').val();

                // Asegurar que exista input hidden add-to-cart para productos simples
                if (!$form.find('input[type="hidden"][name="add-to-cart"]').length) {
                    var btnVal = $btn.val() || $btn.attr('value');
                    if (btnVal) {
                        $form.append('<input type="hidden" name="add-to-cart" value="' + btnVal + '">');
                    }
                }

                // Validación de archivo obligatorio (satisfecho con archivo subido O diseño guardado)
                if (isRequired && !hasSavedId && (! $fileInput[0].files || !$fileInput[0].files.length)) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    $btn.removeClass('disabled moderncart-loading').removeAttr('disabled');
                    $dropzone.addClass('dropzone-error');
                    if (!$('#dropzone-error-msg').length) {
                        $dropzone.after('<div id="dropzone-error-msg" style="color: #dc2626; font-size: 13px; font-weight: 600; margin-top: 8px;">⚠️ Por favor adjunta tu archivo de diseño o selecciona uno de tus diseños guardados.</div>');
                    }
                    $('html, body').animate({
                        scrollTop: $dropzone.offset().top - 120
                    }, 300);
                    return false;
                }
            });
        }
    }
});
