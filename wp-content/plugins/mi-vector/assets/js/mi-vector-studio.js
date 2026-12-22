/**
 * Estudio Vectorial Mi Vector - Frontend Script
 * Autor: Gerald Alberto
 */

(function ($) {
    'use strict';

    // Estado del estudio
    let canvas = null;
    let eventsBound = false;
    let currentProductId = 0;
    let lastInitializedProductId = 0;
    let canvasWidthCm = 30;
    let canvasHeightCm = 40;
    let currentMockupUrl = '';
    let undoStack = [];
    let redoStack = [];
    let isUndoRedoAction = false;
    let currentZoom = 1;

    $(document).ready(function () {
        initStudioTriggers();
    });

    /**
     * Inicializa eventos de apertura y cierre del modal
     */
    function initStudioTriggers() {
        // Abrir estudio al pulsar el botón del producto
        $(document).on('click', '.btn-open-mi-vector', function (e) {
            e.preventDefault();
            const btn = $(this);
            currentProductId = btn.data('product-id') || (window.miVectorData ? window.miVectorData.product_id : 0);
            const productName = btn.data('product-name') || 'Diseño Personalizado';
            canvasWidthCm = parseFloat(btn.data('width')) || 30;
            canvasHeightCm = parseFloat(btn.data('height')) || 40;
            currentMockupUrl = btn.data('mockup') || '';

            $('#mv-current-product-name').text(productName);
            $('#mv-current-dimensions').text(canvasWidthCm + ' × ' + canvasHeightCm + ' cm');

            openStudioModal();
        });

        // Cerrar modal
        $('#mv-btn-close-studio').on('click', function () {
            closeStudioModal();
        });

        // Limpiar lienzo
        $('#mv-btn-clear').on('click', function () {
            if (canvas && canvas.getObjects().length > 0) {
                if (confirm(miVectorData.i18n.confirm_clear)) {
                    canvas.clear();
                    canvas.backgroundColor = '#ffffff';
                    applyMockupGuide();
                    canvas.renderAll();
                    recordState();
                }
            }
        });

        // Guardar diseño
        $('#mv-btn-save-design').on('click', function () {
            saveAndAttachDesign();
        });

        // Teclas de acceso rápido (Ctrl+Z, Ctrl+Y, Delete)
        $(document).on('keydown', function (e) {
            if (!$('#mi-vector-modal-overlay').is(':visible')) return;

            const activeObj = canvas ? canvas.getActiveObject() : null;
            if (activeObj && activeObj.isEditing) return;

            // Ctrl+Z (Undo)
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                e.preventDefault();
                undo();
            }
            // Ctrl+Y o Ctrl+Shift+Z (Redo)
            else if (((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') || ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key.toLowerCase() === 'z')) {
                e.preventDefault();
                redo();
            }
            // Supr o Backspace para eliminar objeto seleccionado
            else if (e.key === 'Delete' || e.key === 'Backspace') {
                if (activeObj && !activeObj.isEditing) {
                    e.preventDefault();
                    deleteActiveObject();
                }
            }
        });
    }

    /**
     * Abre el modal y ajusta el lienzo al tamaño adecuado
     */
    function openStudioModal() {
        $('#mi-vector-modal-overlay').fadeIn(150, function () {
            initFabricCanvas();
            if (!eventsBound) {
                bindToolbarEvents();
                bindPropertiesEvents();
                eventsBound = true;
            }
        });
    }

    /**
     * Cierra el modal del estudio
     */
    function closeStudioModal() {
        $('#mi-vector-modal-overlay').fadeOut(150);
    }

    /**
     * Inicializa la instancia de Fabric.js proporcional a los centímetros reales
     */
    function initFabricCanvas() {
        const container = $('#mv-canvas-container');
        const availWidth = Math.max(container.width() - 80, 400);
        const availHeight = Math.max(container.height() - 80, 400);

        const ratio = canvasWidthCm / canvasHeightCm;
        let cWidth = 560;
        let cHeight = 560 / ratio;

        if (cHeight > availHeight) {
            cHeight = availHeight;
            cWidth = cHeight * ratio;
        }
        if (cWidth > availWidth) {
            cWidth = availWidth;
            cHeight = cWidth / ratio;
        }

        cWidth = Math.round(cWidth);
        cHeight = Math.round(cHeight);

        if (!canvas) {
            canvas = new fabric.Canvas('mi-vector-canvas', {
                width: cWidth,
                height: cHeight,
                backgroundColor: '#ffffff',
                preserveObjectStacking: true,
                selectionColor: 'rgba(99, 102, 241, 0.15)',
                selectionBorderColor: '#6366f1',
                selectionLineWidth: 1.5,
            });

            fabric.Object.prototype.set({
                transparentCorners: false,
                cornerColor: '#6366f1',
                cornerStrokeColor: '#ffffff',
                borderColor: '#6366f1',
                cornerSize: 10,
                cornerStyle: 'circle',
                padding: 4,
            });

            canvas.on('selection:created', onObjectSelected);
            canvas.on('selection:updated', onObjectSelected);
            canvas.on('selection:cleared', onSelectionCleared);

            canvas.on('object:modified', recordState);
            canvas.on('object:added', function () {
                if (!isUndoRedoAction) recordState();
            });
            canvas.on('object:removed', function () {
                if (!isUndoRedoAction) recordState();
            });

            lastInitializedProductId = currentProductId;
            applyMockupGuide();
            recordState();
        } else if (lastInitializedProductId !== currentProductId) {
            canvas.clear();
            canvas.setWidth(cWidth);
            canvas.setHeight(cHeight);
            canvas.backgroundColor = '#ffffff';
            undoStack = [];
            redoStack = [];
            lastInitializedProductId = currentProductId;
            applyMockupGuide();
            canvas.renderAll();
            recordState();
        } else {
            canvas.renderAll();
        }
    }

    /**
     * Aplica guía de Mockup en el contenedor si está configurada en el producto
     */
    function applyMockupGuide() {
        const wrapper = $('.mv-artboard-wrapper');
        if (currentMockupUrl) {
            wrapper.css({
                'background-image': 'url("' + currentMockupUrl + '")',
                'background-size': 'contain',
                'background-position': 'center',
                'background-repeat': 'no-repeat'
            });
            if (canvas) {
                canvas.backgroundColor = '';
            }
        } else {
            wrapper.css('background-image', 'none');
        }
    }

    /**
     * Registra el estado actual en la pila de deshacer
     */
    function recordState() {
        if (isUndoRedoAction || !canvas) return;

        const json = JSON.stringify(canvas.toJSON(['selectable', 'evented']));
        undoStack.push(json);
        redoStack = [];

        if (undoStack.length > 25) {
            undoStack.shift();
        }
    }

    /**
     * Deshacer acción
     */
    function undo() {
        if (undoStack.length <= 1 || !canvas) return;

        isUndoRedoAction = true;
        const currentState = undoStack.pop();
        redoStack.push(currentState);

        const prevState = undoStack[undoStack.length - 1];
        canvas.loadFromJSON(prevState, function () {
            canvas.renderAll();
            isUndoRedoAction = false;
        });
    }

    /**
     * Rehacer acción
     */
    function redo() {
        if (redoStack.length === 0 || !canvas) return;

        isUndoRedoAction = true;
        const nextState = redoStack.pop();
        undoStack.push(nextState);

        canvas.loadFromJSON(nextState, function () {
            canvas.renderAll();
            isUndoRedoAction = false;
        });
    }

    /**
     * Configuración de la barra de herramientas y cajones
     */
    function bindToolbarEvents() {
        $('.mv-tool-btn').on('click', function () {
            const tool = $(this).data('tool');

            $('.mv-tool-btn').removeClass('active');
            $(this).addClass('active');

            if (tool === 'select') {
                $('#mv-drawer').removeClass('open');
            } else {
                $('#mv-drawer').addClass('open');
                $('.mv-drawer-section').hide();
                $('#drawer-' + tool).fadeIn(100);
            }
        });

        $('.btn-add-heading').on('click', function () {
            addVectorText('TÍTULO', 42, 'bold');
        });
        $('.btn-add-subheading').on('click', function () {
            addVectorText('Subtítulo del Producto', 26, 'bold');
        });
        $('.btn-add-paragraph').on('click', function () {
            addVectorText('Escribe aquí tu texto...', 18, 'normal');
        });

        $('.mv-shape-btn').on('click', function () {
            const shapeType = $(this).data('shape');
            addVectorShape(shapeType);
        });

        // Filtros y selección de la Biblioteca de Elementos Prediseñados
        $('#mv-element-cat-filter').on('change', filterElementsGrid);
        $('#mv-element-search').on('input', filterElementsGrid);

        $(document).on('click', '.mv-element-card', function () {
            const relPath = $(this).data('rel-path');
            if (relPath) {
                addLibraryElement(relPath, $(this));
            }
        });

        $('#mv-logo-file-input').on('change', function () {
            if (this.files && this.files[0]) {
                handleLogoUpload(this.files[0]);
                this.value = '';
            }
        });

        $('.bg-swatch').on('click', function () {
            const color = $(this).data('color');
            if (!canvas) return;

            if (color === 'transparent') {
                canvas.backgroundColor = '';
                $('.mv-artboard-wrapper').css('background', 'repeating-conic-gradient(#cbd5e1 0% 25%, transparent 0% 50%) 50% / 14px 14px');
            } else {
                canvas.backgroundColor = color;
                $('.mv-artboard-wrapper').css('background', color);
            }
            canvas.renderAll();
            recordState();
        });

        $('#mv-btn-undo').on('click', undo);
        $('#mv-btn-redo').on('click', redo);

        $('#mv-btn-zoom-in').on('click', function () {
            zoomCanvas(1.15);
        });
        $('#mv-btn-zoom-out').on('click', function () {
            zoomCanvas(0.85);
        });
        $('#mv-btn-zoom-fit').on('click', function () {
            resetZoomCanvas();
        });
    }

    function zoomCanvas(factor) {
        if (!canvas) return;
        currentZoom = currentZoom * factor;
        if (currentZoom < 0.3) currentZoom = 0.3;
        if (currentZoom > 3) currentZoom = 3;

        $('.mv-artboard-wrapper').css({
            'transform': 'scale(' + currentZoom + ')',
            'transform-origin': 'center center',
            'transition': 'transform 0.15s ease-out'
        });
    }

    function resetZoomCanvas() {
        currentZoom = 1;
        $('.mv-artboard-wrapper').css({
            'transform': 'scale(1)',
            'transition': 'transform 0.15s ease-out'
        });
    }

    /**
     * Añade texto vectorial (IText) editable con doble clic
     */
    function addVectorText(text, fontSize, fontWeight) {
        if (!canvas) return;

        const itext = new fabric.IText(text, {
            left: canvas.width / 2,
            top: canvas.height / 2,
            fontFamily: 'Montserrat',
            fontSize: fontSize || 32,
            fontWeight: fontWeight || 'normal',
            fill: '#0f172a',
            originX: 'center',
            originY: 'center',
            cursorColor: '#6366f1',
        });

        canvas.add(itext);
        canvas.setActiveObject(itext);
        canvas.renderAll();
    }

    /**
     * Añade las 9 formas vectoriales de la biblioteca
     */
    function addVectorShape(type) {
        if (!canvas) return;

        let shape = null;
        const centerX = canvas.width / 2;
        const centerY = canvas.height / 2;

        switch (type) {
            case 'rect':
                shape = new fabric.Rect({
                    left: centerX,
                    top: centerY,
                    width: 140,
                    height: 100,
                    fill: '#6366f1',
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'rounded_rect':
                shape = new fabric.Rect({
                    left: centerX,
                    top: centerY,
                    width: 150,
                    height: 100,
                    fill: '#4f46e5',
                    rx: 18,
                    ry: 18,
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'circle':
                shape = new fabric.Circle({
                    left: centerX,
                    top: centerY,
                    radius: 60,
                    fill: '#0284c7',
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'triangle':
                shape = new fabric.Triangle({
                    left: centerX,
                    top: centerY,
                    width: 130,
                    height: 110,
                    fill: '#10b981',
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'star':
                shape = new fabric.Polygon([
                    { x: 0, y: -55 },
                    { x: 16, y: -18 },
                    { x: 53, y: -18 },
                    { x: 24, y: 6 },
                    { x: 35, y: 46 },
                    { x: 0, y: 23 },
                    { x: -35, y: 46 },
                    { x: -24, y: 6 },
                    { x: -53, y: -18 },
                    { x: -16, y: -18 }
                ], {
                    left: centerX,
                    top: centerY,
                    fill: '#eab308',
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'line':
                shape = new fabric.Line([centerX - 100, centerY, centerX + 100, centerY], {
                    stroke: '#0f172a',
                    strokeWidth: 4,
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'arrow':
                shape = new fabric.Polygon([
                    { x: -60, y: -15 },
                    { x: 10, y: -15 },
                    { x: 10, y: -35 },
                    { x: 60, y: 0 },
                    { x: 10, y: 35 },
                    { x: 10, y: 15 },
                    { x: -60, y: 15 }
                ], {
                    left: centerX,
                    top: centerY,
                    fill: '#ea580c',
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'heart':
                shape = new fabric.Path('M 0 -30 C -25 -60 -70 -20 0 45 C 70 -20 25 -60 0 -30 Z', {
                    left: centerX,
                    top: centerY,
                    fill: '#dc2626',
                    scaleX: 1.3,
                    scaleY: 1.3,
                    originX: 'center',
                    originY: 'center',
                });
                break;

            case 'shield':
                shape = new fabric.Path('M 0 -55 L 48 -35 L 48 5 C 48 38 0 58 0 58 C 0 58 -48 38 -48 5 L -48 -35 Z', {
                    left: centerX,
                    top: centerY,
                    fill: '#1e293b',
                    originX: 'center',
                    originY: 'center',
                });
                break;
        }

        if (shape) {
            canvas.add(shape);
            canvas.setActiveObject(shape);
            canvas.renderAll();
        }
    }

    /**
     * Filtra la cuadrícula de la biblioteca de elementos por categoría y texto
     */
    function filterElementsGrid() {
        const selectedCat = $('#mv-element-cat-filter').val() || 'all';
        const query = ($('#mv-element-search').val() || '').toLowerCase().trim();

        $('.mv-element-card').each(function () {
            const card = $(this);
            const itemCat = card.data('category');
            const itemName = String(card.data('name') || '');

            const matchCat = (selectedCat === 'all' || itemCat === selectedCat);
            const matchSearch = (!query || itemName.indexOf(query) !== -1);

            card.toggle(matchCat && matchSearch);
        });
    }

    /**
     * Carga un elemento prediseñado desde la biblioteca y lo coloca en el lienzo
     */
    function addLibraryElement(relPath, cardEl) {
        if (!canvas) return;

        cardEl.css('opacity', '0.5');

        $.ajax({
            url: miVectorData.ajax_url,
            type: 'POST',
            data: {
                action: 'mi_vector_get_element_data',
                nonce: miVectorData.nonce,
                rel_path: relPath,
            },
            success: function (res) {
                cardEl.css('opacity', '1');
                if (!res.success || !res.data) {
                    alert((res.data && res.data.message) ? res.data.message : miVectorData.i18n.error);
                    return;
                }

                if (res.data.is_svg && res.data.svg_content) {
                    fabric.loadSVGFromString(res.data.svg_content, function (objects, options) {
                        if (!objects || objects.length === 0) return;
                        const svgObj = fabric.util.groupSVGElements(objects, options);
                        svgObj.scaleToWidth(Math.min(canvas.width * 0.4, 180));
                        svgObj.set({
                            left: canvas.width / 2,
                            top: canvas.height / 2,
                            originX: 'center',
                            originY: 'center',
                        });
                        canvas.add(svgObj);
                        canvas.setActiveObject(svgObj);
                        canvas.renderAll();
                    });
                } else if (res.data.data_url) {
                    fabric.Image.fromURL(res.data.data_url, function (img) {
                        img.scaleToWidth(Math.min(canvas.width * 0.4, 180));
                        img.set({
                            left: canvas.width / 2,
                            top: canvas.height / 2,
                            originX: 'center',
                            originY: 'center',
                        });
                        canvas.add(img);
                        canvas.setActiveObject(img);
                        canvas.renderAll();
                    }, { crossOrigin: 'anonymous' });
                }
            },
            error: function () {
                cardEl.css('opacity', '1');
                alert(miVectorData.i18n.error);
            }
        });
    }

    /**
     * Sube un logo PNG o SVG por AJAX y lo incrusta en el lienzo
     */
    function handleLogoUpload(file) {
        const formData = new FormData();
        formData.append('action', 'mi_vector_upload_image');
        formData.append('nonce', miVectorData.nonce);
        formData.append('logo_file', file);

        const statusEl = $('#mv-upload-status');
        statusEl.html('<span class="mv-spinner"></span> ' + miVectorData.i18n.uploading_logo).css('color', '#38bdf8');

        $.ajax({
            url: miVectorData.ajax_url,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (res) {
                if (res.success && res.data.url) {
                    statusEl.text('¡Logo subido con éxito!').css('color', '#4ade80');
                    setTimeout(() => statusEl.text(''), 3000);

                    if (res.data.is_svg) {
                        fabric.loadSVGFromURL(res.data.url, function (objects, options) {
                            const svgObj = fabric.util.groupSVGElements(objects, options);
                            svgObj.scaleToWidth(Math.min(canvas.width * 0.5, 220));
                            svgObj.set({
                                left: canvas.width / 2,
                                top: canvas.height / 2,
                                originX: 'center',
                                originY: 'center',
                            });
                            canvas.add(svgObj);
                            canvas.setActiveObject(svgObj);
                            canvas.renderAll();
                        });
                    } else {
                        // Usar data_url en Base64 para que el PNG quede 100% incrustado dentro del archivo SVG exportado
                        const imgSrc = res.data.data_url || res.data.url;
                        fabric.Image.fromURL(imgSrc, function (img) {
                            img.scaleToWidth(Math.min(canvas.width * 0.5, 220));
                            img.set({
                                left: canvas.width / 2,
                                top: canvas.height / 2,
                                originX: 'center',
                                originY: 'center',
                            });
                            canvas.add(img);
                            canvas.setActiveObject(img);
                            canvas.renderAll();
                        }, { crossOrigin: 'anonymous' });
                    }
                } else {
                    statusEl.text((res.data && res.data.message) ? res.data.message : miVectorData.i18n.error).css('color', '#f87171');
                }
            },
            error: function () {
                statusEl.text(miVectorData.i18n.error).css('color', '#f87171');
            }
        });
    }

    /**
     * Sincroniza el panel de propiedades cuando se selecciona un objeto
     */
    function onObjectSelected(e) {
        const obj = e.selected ? e.selected[0] : canvas.getActiveObject();
        if (!obj) return;

        $('#mv-empty-selection-note').hide();

        const isText = (obj.type === 'i-text' || obj.type === 'text');
        if (isText) {
            $('#mv-selected-type-label').text('Texto Vectorial');
            $('.prop-text-only').show();

            $('#mv-font-family').val(obj.fontFamily || 'Montserrat');
            $('#mv-font-size').val(Math.round(obj.fontSize * (obj.scaleX || 1)));

            $('#mv-btn-bold').toggleClass('active', obj.fontWeight === 'bold');
            $('#mv-btn-italic').toggleClass('active', obj.fontStyle === 'italic');
        } else {
            $('#mv-selected-type-label').text('Objeto: ' + obj.type.toUpperCase());
            $('.prop-text-only').hide();
        }

        const currentFill = (typeof obj.fill === 'string') ? obj.fill : '#000000';
        if (currentFill.indexOf('#') === 0 && currentFill.length === 7) {
            $('#mv-fill-color').val(currentFill);
            $('#mv-fill-color-hex').val(currentFill);
        }

        const currentStroke = (typeof obj.stroke === 'string') ? obj.stroke : '#000000';
        if (currentStroke.indexOf('#') === 0 && currentStroke.length === 7) {
            $('#mv-stroke-color').val(currentStroke);
        }
        $('#mv-stroke-width').val(obj.strokeWidth || 0);
    }

    function onSelectionCleared() {
        $('#mv-selected-type-label').text('Propiedades');
        $('.prop-text-only').hide();
        $('#mv-empty-selection-note').show();
    }

    /**
     * Configuración de controles del panel de propiedades
     */
    function bindPropertiesEvents() {
        $('#mv-font-family').on('change', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj && (obj.type === 'i-text' || obj.type === 'text')) {
                obj.set('fontFamily', $(this).val());
                canvas.renderAll();
                recordState();
            }
        });

        // Tamaño de fuente (normalizando scaleX/scaleY para evitar saltos de doble escala)
        $('#mv-font-size').on('input change', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj && (obj.type === 'i-text' || obj.type === 'text')) {
                const newSize = Math.max(8, Math.min(300, parseInt($(this).val(), 10) || 24));
                obj.set({
                    fontSize: newSize,
                    scaleX: 1,
                    scaleY: 1,
                });
                obj.setCoords();
                canvas.renderAll();
            }
        }).on('change', recordState);

        $('#mv-btn-bold').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj && (obj.type === 'i-text' || obj.type === 'text')) {
                const isBold = obj.fontWeight === 'bold';
                obj.set('fontWeight', isBold ? 'normal' : 'bold');
                $(this).toggleClass('active', !isBold);
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-btn-italic').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj && (obj.type === 'i-text' || obj.type === 'text')) {
                const isItalic = obj.fontStyle === 'italic';
                obj.set('fontStyle', isItalic ? 'normal' : 'italic');
                $(this).toggleClass('active', !isItalic);
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-fill-color').on('input', function () {
            const val = $(this).val();
            $('#mv-fill-color-hex').val(val);
            applyFillColor(val);
        }).on('change', recordState);

        $('#mv-fill-color-hex').on('change', function () {
            const val = $(this).val();
            if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                $('#mv-fill-color').val(val);
                applyFillColor(val);
                recordState();
            }
        });

        $('#mv-stroke-color').on('input', function () {
            applyStrokeColor($(this).val());
        }).on('change', recordState);

        $('#mv-stroke-width').on('input change', function () {
            applyStrokeWidth(parseInt($(this).val(), 10) || 0);
        }).on('change', recordState);

        $('#mv-align-center-h').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj) {
                obj.centerH();
                obj.setCoords();
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-align-center-v').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj) {
                obj.centerV();
                obj.setCoords();
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-layer-up').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj) {
                canvas.bringForward(obj);
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-layer-down').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj) {
                canvas.sendBackwards(obj);
                canvas.renderAll();
                recordState();
            }
        });

        $('#mv-obj-duplicate').on('click', function () {
            const obj = canvas ? canvas.getActiveObject() : null;
            if (obj) {
                obj.clone(function (cloned) {
                    cloned.set({
                        left: obj.left + 20,
                        top: obj.top + 20,
                        evented: true,
                    });
                    canvas.add(cloned);
                    canvas.setActiveObject(cloned);
                    canvas.renderAll();
                });
            }
        });

        $('#mv-obj-delete').on('click', function () {
            deleteActiveObject();
        });
    }

    function applyFillColor(color) {
        const obj = canvas ? canvas.getActiveObject() : null;
        if (obj) {
            if (obj.type === 'group' && typeof obj.getObjects === 'function') {
                obj.getObjects().forEach(function (child) {
                    if (child.fill && child.fill !== 'none') {
                        child.set('fill', color);
                    }
                });
            } else {
                obj.set('fill', color);
            }
            canvas.renderAll();
        }
    }

    function applyStrokeColor(color) {
        const obj = canvas ? canvas.getActiveObject() : null;
        if (obj) {
            obj.set('stroke', color);
            if (!obj.strokeWidth || obj.strokeWidth === 0) {
                obj.set('strokeWidth', 2);
                $('#mv-stroke-width').val(2);
            }
            canvas.renderAll();
        }
    }

    function applyStrokeWidth(width) {
        const obj = canvas ? canvas.getActiveObject() : null;
        if (obj) {
            obj.set('strokeWidth', width);
            canvas.renderAll();
        }
    }

    function deleteActiveObject() {
        if (!canvas) return;
        const activeObj = canvas.getActiveObject();
        if (activeObj) {
            canvas.remove(activeObj);
            canvas.discardActiveObject();
            canvas.renderAll();
        }
    }

    /**
     * Guarda el diseño en SVG a escala 1:1 en centímetros reales + Vista Previa PNG
     */
    function saveAndAttachDesign() {
        if (!canvas) return;

        if (canvas.getObjects().length === 0) {
            alert(miVectorData.i18n.empty_canvas);
            return;
        }

        const saveBtn = $('#mv-btn-save-design');
        saveBtn.prop('disabled', true).html('<span class="mv-spinner"></span> ' + miVectorData.i18n.saving);

        canvas.discardActiveObject();
        canvas.renderAll();

        // 1. Generar SVG puro con dimensiones físicas reales en centímetros (cm) para Illustrator / CorelDraw
        const svgString = canvas.toSVG({
            suppressPreamble: false,
            width: canvasWidthCm + 'cm',
            height: canvasHeightCm + 'cm',
            viewBox: {
                x: 0,
                y: 0,
                width: canvas.width,
                height: canvas.height
            }
        });

        // 2. Generar vista previa PNG rápida
        const pngData = canvas.toDataURL({
            format: 'png',
            quality: 0.92,
            multiplier: 1.5,
        });

        // 3. Enviar al servidor WordPress
        $.ajax({
            url: miVectorData.ajax_url,
            type: 'POST',
            data: {
                action: 'mi_vector_save_design',
                nonce: miVectorData.nonce,
                product_id: currentProductId,
                svg_data: svgString,
                preview_data: pngData,
            },
            success: function (res) {
                saveBtn.prop('disabled', false).html('<span>✅ Guardar y Usar Diseño</span>');

                if (res.success && res.data.token) {
                    $('#mi_vector_design_token').val(res.data.token);
                    $('#mi_vector_svg_url').val(res.data.svg_url);
                    $('#mi_vector_preview_url').val(res.data.preview_url);

                    $('#mi-vector-badge-thumb').attr('src', res.data.preview_url);
                    $('#mi-vector-attached-preview').slideDown();

                    closeStudioModal();
                } else {
                    alert((res.data && res.data.message) ? res.data.message : miVectorData.i18n.error);
                }
            },
            error: function () {
                saveBtn.prop('disabled', false).html('<span>✅ Guardar y Usar Diseño</span>');
                alert(miVectorData.i18n.error);
            }
        });
    }

})(jQuery);
