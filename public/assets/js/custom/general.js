(function () {
	"use strict";

	window.onload = function () {
	};

	// âœ… SOLUCIÃ“N: Evitar que el modal de carga se quede pegado al dar "AtrÃ¡s" en el navegador
	window.addEventListener('pageshow', function (event) {
		if (event.persisted || (typeof window.performance != "undefined" && window.performance.navigation.type === 2)) {
			cerrarcargando();
		}
	});

	/************************ modal cargando ************************/
	$('.opcmenu').on('click', function (e) {
		abrircargando('Cargando Opcion...');
	});

	function setMensajeCargando(mensaje) {
		var cadmensaje = '';
		if ((mensaje === undefined) || (mensaje == '')) {
			cadmensaje = "<div class='texto'>Procesando la informaciÃ³n<br>espere por favor</div>";
		}
		else {
			cadmensaje = "<div class='texto'>" + mensaje + "</div>";
		}
		return cadmensaje;
	}

	// âœ… EXPONER cerrarcargando al scope global
	window.cerrarcargando = function () {
		$("#WindowLoad").remove();
	}






	// ✅ EXPONER abrircargando al scope global - DISEÑO PREMIUM SIC
	window.abrircargando = function (mensaje) {
		cerrarcargando();
		var texto = (mensaje && String(mensaje).trim() !== '')
			? String(mensaje)
			: 'Procesando la información, espere por favor…';

		var $overlay = $('<div id="WindowLoad" class="sic-loader-overlay" role="status" aria-live="polite">' +
			'<div class="sic-loader-card">' +
				'<div class="sic-loader-spinner">' +
					'<div class="sic-loader-ring"></div>' +
					'<div class="sic-loader-dot">SIC</div>' +
				'</div>' +
				'<div class="sic-loader-title">Procesando</div>' +
				'<div class="sic-loader-text"></div>' +
			'</div>' +
		'</div>');

		$overlay.find('.sic-loader-text').text(texto);
		$('body').append($overlay);
	};
	// VersiÃ³n alternativa con spinner CSS (por si no hay gif)
	window.abrircargandoSimple = function (mensaje) {
		cerrarcargando();

		mensaje = setMensajeCargando(mensaje);

		var html = `
			<div id="WindowLoad" style="
				position: fixed;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				background: rgba(0, 0, 0, 0.8);
				z-index: 99999;
				display: flex;
				justify-content: center;
				align-items: center;
			">
				<div style="text-align: center; color: white;">
					<div class="spinner-border text-light" role="status" style="width: 4rem; height: 4rem; margin-bottom: 20px;">
						<span class="visually-hidden">Cargando...</span>
					</div>
					<div class="msjcargando" style="font-size: 18px; font-weight: 600;">
						${mensaje}
					</div>
				</div>
			</div>
		`;

		$('body').append(html);
	}

	window.showAlertBS5 = function (texto, tipo, contenedor, velocidad = 100) {
		const id = "rd" + Math.floor((Math.random() * 500) + 1);

		const html = `
	        <div id="${id}" class="alert alert-${tipo} alert-dismissible fade show alertawrelative" role="alert"
	            style="z-index:999999;">
	            <span class="icon mdi mdi-check"></span>
	            <strong>${tipo === "success" ? "Bien Hecho!" : "Error!"}</strong> ${texto}
	            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	        </div>
	    `;

		$(contenedor).append(html);
		setTimeout(() => {
			const $alert = $("#" + id);

			$alert.fadeOut(velocidad, function () {
				// Bootstrap 5 destruye la alerta completamente
				const alertInstance = bootstrap.Alert.getOrCreateInstance($alert[0]);
				alertInstance.close();
			});

		}, velocidad);

	};


	window.alertmobil = function (texto) {
		showAlertBS5(texto, "success", ".panel-ajax-alert-mobil", 100);
	};

	window.alertdangermobil = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-mobil", 100);
	};

	window.alertdangermobil_lenta = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-mobil", 1000);
	};

	window.alertajax = function (texto) {
		// debugger;
		showAlertBS5(texto, "success", ".panel-ajax-alert", 1200);
	};

	window.alerterrorajax = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert", 2500);
	};

	window.alerterrorajaxflotante = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert-flotante", 2500);
	};

	window.alerterror505ajax = function (texto) {
		showAlertBS5(texto, "danger", ".panel-ajax-alert", 3000);
	};


	// ✅ Inicializador estándar de Select2 con filtro de búsqueda en todo SIC
	window.sicInitSelect2 = function (ctx, modalParent) {
		if (!window.jQuery) { return; }
		if (!$.fn.select2) {
			if (!window._sicLoadingSelect2) {
				window._sicLoadingSelect2 = $.getScript('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js');
			}
			window._sicLoadingSelect2.done(function () {
				window.sicInitSelect2(ctx, modalParent);
			});
			return;
		}
		var $ctx = ctx ? $(ctx) : $(document);
		var $parent = modalParent ? $(modalParent) : $(document.body);
		$ctx.find('select.form-select').each(function () {
			var $s = $(this);
			var esMultiple = $s.prop('multiple');
			if ($s.hasClass('select2-hidden-accessible')) {
				$s.select2('destroy');
			}
			var opts = {
				width: '100%',
				minimumResultsForSearch: 0,
				dropdownParent: $parent,
				closeOnSelect: !esMultiple,
				language: {
					noResults: function () { return 'No se encontraron resultados'; },
					searching: function () { return 'Buscando…'; }
				}
			};
			if (esMultiple) {
				opts.placeholder = $s.attr('data-placeholder') || 'Seleccione una o más opciones';
			}
			$s.select2(opts);
		});
	};

	// Auto-enfocar el buscador de Select2 al abrir (compatible con modales Bootstrap 5)
	if (window.jQuery) {
		var _s2LastMouseX = null;
		var _s2LastMouseY = null;

		$(document).on('select2:open', function () {
			setTimeout(function () {
				var field = document.querySelector('.select2-container--open .select2-search__field');
				if (field) { field.focus(); }
			}, 10);
		});

		// Evitar que el scroll con teclado en Select2 dispare mouseenter falso y devuelva el cursor arriba
		$(document).on('keydown', '.select2-search__field, .select2-selection', function (e) {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'PageDown' || e.key === 'PageUp') {
				var $opts = $('.select2-container--open .select2-results__options');
				if ($opts.length) {
					$opts.addClass('sic-s2-keyboard');
					requestAnimationFrame(function () {
						var active = $opts.find('.select2-results__option--highlighted')[0];
						if (active && typeof active.scrollIntoView === 'function') {
							active.scrollIntoView({ block: 'nearest' });
						}
					});
				}
			}
		});

		$(document).on('mousemove', function (e) {
			if (_s2LastMouseX !== null && (_s2LastMouseX !== e.clientX || _s2LastMouseY !== e.clientY)) {
				$('.select2-results__options.sic-s2-keyboard').removeClass('sic-s2-keyboard');
			}
			_s2LastMouseX = e.clientX;
			_s2LastMouseY = e.clientY;
		});
	}

	// ✅ Confirmación estándar premium antes de cualquier INSERT / UPDATE / DELETE en SIC
	window.sicConfirmar = function (opts, onConfirm) {
		var cfg = $.extend({
			title: '¿Confirmar operación?',
			text: '¿Está seguro de guardar estos cambios?',
			icon: 'question',
			confirmText: 'Sí, guardar',
			cancelText: 'Cancelar'
		}, opts || {});

		if (typeof Swal === 'undefined') {
			if (window.confirm(cfg.title + '\n' + cfg.text) && typeof onConfirm === 'function') {
				onConfirm();
			}
			return;
		}

		Swal.fire({
			title: cfg.title,
			text: cfg.text,
			icon: cfg.icon,
			showCancelButton: true,
			reverseButtons: true,
			confirmButtonText: cfg.confirmText,
			cancelButtonText: cfg.cancelText,
			confirmButtonColor: '#1d3a6d',
			cancelButtonColor: '#64748b',
			focusCancel: false
		}).then(function (result) {
			if (result.isConfirmed && typeof onConfirm === 'function') {
				onConfirm();
			}
		});
	};

	// ✅ Toast elegante para éxitos / avisos rápidos (esquina superior derecha)
	window.sicToast = function (texto, tipo) {
		var icon = tipo || 'success';
		if (typeof Swal === 'undefined') { return; }
		Swal.fire({
			toast: true,
			position: 'bottom-end',
			icon: icon,
			title: texto,
			showConfirmButton: false,
			timer: 2600,
			timerProgressBar: true,
			didOpen: function (toast) {
				toast.addEventListener('mouseenter', Swal.stopTimer);
				toast.addEventListener('mouseleave', Swal.resumeTimer);
			}
		});
	};

	// ✅ Manejador global de errores AJAX (incluye sesión expirada 401/419)
	window.sicErrorAjax = function (xhr) {
		if (xhr && (xhr.status === 401 || xhr.status === 419)) {
			if (typeof Swal !== 'undefined') {
				Swal.fire({
					icon: 'warning',
					title: 'Sesión expirada',
					text: 'Tu sesión ha caducado por inactividad. Serás redirigido al inicio de sesión.',
					confirmButtonText: 'Ir al login',
					confirmButtonColor: '#1d3a6d',
					allowOutsideClick: false
				}).then(function () {
					window.location.href = (window.baseUrl || '').replace(/\/$/, '') + '/login';
				});
			} else {
				window.location.href = (window.baseUrl || '').replace(/\/$/, '') + '/login';
			}
			return;
		}
		var msg = 'Ocurrió un error al procesar la solicitud.';
		if (xhr && xhr.responseJSON) {
			if (xhr.responseJSON.errors) {
				msg = Object.values(xhr.responseJSON.errors).map(function (e) { return e.join(' '); }).join('\n');
			} else if (xhr.responseJSON.message) {
				msg = xhr.responseJSON.message;
			}
		}
		if (typeof Swal !== 'undefined') {
			Swal.fire({ icon: 'error', title: 'Atención', text: msg, confirmButtonText: 'Aceptar', confirmButtonColor: '#1d3a6d' });
		} else {
			alert(msg);
		}
	};

	// ✅ Helper global AJAX POST con loader, manejo de 419/401 y protección de botón
	window.sicAjaxPost = function (url, data, opts) {
		var cfg = $.extend({
			mensaje: 'Procesando…',
			loader: true,
			btn: null,
			onSuccess: null,
			onError: null,
			onAlways: null
		}, opts || {});

		var $btn = cfg.btn ? $(cfg.btn).prop('disabled', true) : null;
		if (cfg.loader) { abrircargando(cfg.mensaje); }

		var fullUrl = /^https?:\/\//i.test(url)
			? url
			: (window.baseUrl || '').replace(/\/$/, '') + url;

		return $.post(fullUrl, data)
			.done(function (res) {
				if (cfg.loader) { cerrarcargando(); }
				if (typeof cfg.onSuccess === 'function') { cfg.onSuccess(res); }
			})
			.fail(function (xhr) {
				if (cfg.loader) { cerrarcargando(); }
				if (typeof cfg.onError === 'function') { cfg.onError(xhr); }
				else { window.sicErrorAjax(xhr); }
			})
			.always(function () {
				if ($btn) { $btn.prop('disabled', false); }
				if (typeof cfg.onAlways === 'function') { cfg.onAlways(); }
			});
	};

	// ✅ Helper global para crear tablas Tabulator estandarizadas en SIC
	window.sicCrearTabla = function (selector, opciones) {
		var el = typeof selector === 'string' ? document.querySelector(selector) : selector;
		if (!el || typeof Tabulator === 'undefined') { return null; }

		var opts = opciones || {};
		var onClick = opts.onClick || null;
		var onDblClick = opts.onDblClick || null;
		delete opts.onClick;
		delete opts.onDblClick;

		var config = $.extend(true, {
			layout: 'fitColumns',
			columnDefaults: { widthGrow: 1 },
			height: '65vh',
			pagination: true,
			paginationSize: 50,
			paginationSizeSelector: [25, 50, 100, 250, true],
			placeholder: 'No hay registros para mostrar.',
			locale: 'es',
			langs: {
				es: {
					pagination: {
						first: '«', first_title: 'Primera',
						last: '»', last_title: 'Última',
						prev: '‹', prev_title: 'Anterior',
						next: '›', next_title: 'Siguiente',
						page_size: 'Filas'
					}
				}
			}
		}, opts);

		if (config.layout === 'fitColumns' && Array.isArray(config.columns)) {
			(function normalizarCols(cols) {
				cols.forEach(function (col) {
					if (Array.isArray(col.columns)) {
						normalizarCols(col.columns);
					} else if (col.width && col.width > 70 && !col.widthGrow) {
						col.minWidth = col.minWidth || col.width;
						delete col.width;
						col.widthGrow = 1;
					}
				});
			})(config.columns);
		}

		var tabla = new Tabulator(el, config);

		tabla.on('rowClick', function (e, row) {
			$(el).find('.tabulator-row').removeClass('sic-row-selected');
			row.getElement().classList.add('sic-row-selected');
			if (typeof onClick === 'function') { onClick(row.getData(), row, e); }
		});

		tabla.on('rowDblClick', function (e, row) {
			$(el).find('.tabulator-row').removeClass('sic-row-selected');
			row.getElement().classList.add('sic-row-selected');
			if (typeof onDblClick === 'function') { onDblClick(row.getData(), row, e); }
		});

		return tabla;
	};

	// ✅ Exportación directa a .xlsx real con estilos corporativos SIC (vía ExcelJS)
	window.sicDescargarExcel = function (tabla, nombreArchivo, nombreHoja) {
		if (!tabla) { return; }
		if (typeof ExcelJS === 'undefined') {
			sicToast('No se pudo cargar el generador ExcelJS', 'error');
			return;
		}

		var archivo = (nombreArchivo || 'reporte_sic') + '.xlsx';
		var hoja = (nombreHoja || 'Datos').substring(0, 31);

		abrircargando('Generando archivo Excel (.xlsx)…');

		setTimeout(function () {
			try {
				var wb = new ExcelJS.Workbook();
				wb.creator = 'SIC - Sistema Integral Contable';
				wb.created = new Date();

				var ws = wb.addWorksheet(hoja, {
					views: [{ state: 'frozen', ySplit: 1 }]
				});

				// Obtener columnas visibles con field de Tabulator
				var cols = tabla.getColumns()
					.map(function (c) { return c.getDefinition(); })
					.filter(function (def) { return def && def.field && def.download !== false; });

				var rows = tabla.getData('active') || [];

				// Calcular anchos automáticos
				var widths = cols.map(function (c) {
					return Math.max(String(c.titleDownload || c.title || c.field).length + 4, 12);
				});

				// Fila de encabezados
				var headerRow = ws.addRow(cols.map(function (c) { return c.titleDownload || c.title || c.field; }));
				headerRow.height = 26;
				headerRow.eachCell(function (cell) {
					cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
					cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
					cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: false };
					cell.border = {
						top:    { style: 'thin', color: { argb: 'FF0F254A' } },
						bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
						left:   { style: 'thin', color: { argb: 'FF2E4E87' } },
						right:  { style: 'thin', color: { argb: 'FF2E4E87' } }
					};
				});

				// Filas de datos (limpiando null / undefined / espacios vacíos)
				var thinBorder = {
					top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
					bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
					left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
					right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
				};

				rows.forEach(function (item, idx) {
					var vals = cols.map(function (c, ci) {
						var raw = item[c.field];
						if (raw === null || raw === undefined) { return ''; }
						var str = String(raw).trim();
						if (str === '' || str.toLowerCase() === 'null') { return ''; }
						if (str.length + 3 > widths[ci]) {
							widths[ci] = Math.min(str.length + 3, 52);
						}
						if (c.hozAlign === 'right' && !isNaN(Number(str)) && str !== '') {
							return Number(str);
						}
						return str;
					});

					var r = ws.addRow(vals);
					r.height = 20;
					var esPar = (idx % 2 === 1);
					var esNivel1 = (Number(item.nivel) === 1 || Number(item.nivel) === 2);

					r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
						var def = cols[colNumber - 1] || {};
						cell.font = { name: 'Calibri', size: 10.5, bold: esNivel1, color: { argb: 'FF0F172A' } };
						cell.alignment = {
							vertical: 'middle',
							horizontal: def.hozAlign === 'right' ? 'right' : (def.hozAlign === 'center' ? 'center' : 'left')
						};
						cell.border = thinBorder;
						if (def.excelNumFmt && typeof cell.value === 'number') {
							cell.numFmt = def.excelNumFmt;
						}
						if (esNivel1) {
							cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEEF4FF' } };
						} else if (esPar) {
							cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
						}
					});
				});

				// Aplicar anchos y auto-filtro
				widths.forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
				ws.autoFilter = {
					from: { row: 1, column: 1 },
					to:   { row: 1, column: cols.length }
				};

				wb.xlsx.writeBuffer().then(function (buffer) {
					var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
					var url = window.URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = url;
					a.download = archivo;
					document.body.appendChild(a);
					a.click();
					document.body.removeChild(a);
					window.URL.revokeObjectURL(url);
					cerrarcargando();
					sicToast('Excel (.xlsx) generado correctamente');
				}).catch(function (err) {
					cerrarcargando();
					sicToast('Error al generar Excel: ' + (err.message || err), 'error');
				});
			} catch (err) {
				cerrarcargando();
				sicToast('Error al generar Excel: ' + (err.message || err), 'error');
			}
		}, 100);
	};

	// ✅ Validación jQuery personalizada (reemplaza tooltips nativos de HTML5)
	window.sicValidarForm = function ($form) {
		$form = $($form);
		$form.attr('novalidate', 'novalidate');
		$form.find('.sic-is-invalid').removeClass('sic-is-invalid');

		var errores = [];
		var $primerInvalido = null;

		$form.find('input, select, textarea').each(function () {
			var $el = $(this);
			if ($el.is(':disabled') || $el.attr('type') === 'hidden') { return; }
			// Ignorar campos dentro de contenedores ocultos (.ocultar o tab-pane inactivo)
			if ($el.closest('.ocultar').length) { return; }

			var rawVal = $el.val();
			var val = Array.isArray(rawVal)
				? rawVal.filter(function (v) { return String(v).trim() !== ''; }).join(',')
				: ((rawVal === null || rawVal === undefined) ? '' : String(rawVal).trim());
			var label = $el.closest('.form-group').closest('div[class*="col-"]').find('label.label, label.form-label').first().text()
				|| $el.attr('name')
				|| 'Campo';
			label = label.replace(/\(\*\)|\*/g, '').trim();

			var invalido = false;
			var msg = '';

			if ($el.prop('required') && val === '') {
				invalido = true;
				msg = 'El campo <b>' + $('<span>').text(label).html() + '</b> es obligatorio.';
			} else if (val !== '') {
				var minLen = parseInt($el.attr('minlength'), 10);
				var maxLen = parseInt($el.attr('maxlength'), 10);
				if (!isNaN(minLen) && val.length < minLen) {
					invalido = true;
					msg = '<b>' + $('<span>').text(label).html() + '</b> debe tener al menos ' + minLen + ' caracteres.';
				} else if (!isNaN(maxLen) && val.length > maxLen) {
					invalido = true;
					msg = '<b>' + $('<span>').text(label).html() + '</b> no debe superar ' + maxLen + ' caracteres.';
				} else if ($el.attr('type') === 'number') {
					var num = Number(val);
					var min = $el.attr('min') !== undefined ? Number($el.attr('min')) : null;
					var max = $el.attr('max') !== undefined ? Number($el.attr('max')) : null;
					if (isNaN(num)) {
						invalido = true;
						msg = '<b>' + $('<span>').text(label).html() + '</b> debe ser un número válido.';
					} else if (min !== null && num < min) {
						invalido = true;
						msg = '<b>' + $('<span>').text(label).html() + '</b> debe ser mayor o igual a ' + min + '.';
					} else if (max !== null && num > max) {
						invalido = true;
						msg = '<b>' + $('<span>').text(label).html() + '</b> no puede ser mayor a ' + max + '.';
					}
				}
			}

			if (invalido) {
				$el.addClass('sic-is-invalid');
				if ($el.hasClass('select2-hidden-accessible')) {
					$el.next('.select2-container').find('.select2-selection--single, .select2-selection--multiple').addClass('sic-is-invalid');
				}
				if (!$primerInvalido) { $primerInvalido = $el; }
				errores.push(msg);
			}
		});

		if (errores.length > 0) {
			if (typeof Swal !== 'undefined') {
				Swal.fire({
					icon: 'warning',
					title: 'Campos por completar',
					html: '<ul class="text-start mb-0 ps-3" style="font-size:13.5px;line-height:1.7;"><li>' + errores.join('</li><li>') + '</li></ul>',
					confirmButtonText: 'Entendido',
					confirmButtonColor: '#1d3a6d'
				}).then(function () {
					if ($primerInvalido) {
						if ($primerInvalido.hasClass('select2-hidden-accessible')) {
							$primerInvalido.select2('open');
						} else {
							$primerInvalido.trigger('focus');
						}
					}
				});
			} else {
				alert(errores.map(function (e) { return e.replace(/<[^>]+>/g, ''); }).join('\n'));
			}
			return false;
		}
		return true;
	};

	// Limpiar borde rojo automáticamente al escribir o cambiar valor
	if (window.jQuery) {
		$(document).on('input change', 'input.sic-is-invalid, select.sic-is-invalid, textarea.sic-is-invalid', function () {
			var $el = $(this);
			$el.removeClass('sic-is-invalid');
			if ($el.hasClass('select2-hidden-accessible')) {
				$el.next('.select2-container').find('.select2-selection--single, .select2-selection--multiple').removeClass('sic-is-invalid');
			}
		});
	}

	// ✅ Función interna para poblar una hoja ExcelJS desde una instancia Tabulator con estilos SIC
	function _sicLlenarHojaExcel(wb, tabla, nombreHoja) {
		var hoja = String(nombreHoja || 'Datos').substring(0, 31);
		var ws = wb.addWorksheet(hoja, { views: [{ state: 'frozen', ySplit: 1 }] });

		var cols = tabla.getColumns()
			.map(function (c) { return c.getDefinition(); })
			.filter(function (def) { return def && def.field && def.download !== false; });

		var rows = tabla.getData('active') || [];
		var widths = cols.map(function (c) { return Math.max(String(c.titleDownload || c.title || c.field).length + 4, 12); });

		var headerRow = ws.addRow(cols.map(function (c) { return c.titleDownload || c.title || c.field; }));
		headerRow.height = 26;
		headerRow.eachCell(function (cell) {
			cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
			cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
			cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: false };
			cell.border = {
				top:    { style: 'thin', color: { argb: 'FF0F254A' } },
				bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
				left:   { style: 'thin', color: { argb: 'FF2E4E87' } },
				right:  { style: 'thin', color: { argb: 'FF2E4E87' } }
			};
		});

		var thinBorder = {
			top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
			bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
			left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
			right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
		};

		rows.forEach(function (item, idx) {
			var vals = cols.map(function (c, ci) {
				var raw = item[c.field];
				if (raw === null || raw === undefined) { return ''; }
				var str = String(raw).trim();
				if (str === '' || str.toLowerCase() === 'null') { return ''; }
				if (str.length + 3 > widths[ci]) { widths[ci] = Math.min(str.length + 3, 52); }
				if (c.hozAlign === 'right' && !isNaN(Number(str)) && str !== '') { return Number(str); }
				return str;
			});

			var r = ws.addRow(vals);
			r.height = 20;
			var esPar = (idx % 2 === 1);
			var esNivel1 = (Number(item.nivel) === 1 || Number(item.nivel) === 2);

			r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
				var def = cols[colNumber - 1] || {};
				cell.font = { name: 'Calibri', size: 10.5, bold: esNivel1, color: { argb: 'FF0F172A' } };
				cell.alignment = {
					vertical: 'middle',
					horizontal: def.hozAlign === 'right' ? 'right' : (def.hozAlign === 'center' ? 'center' : 'left')
				};
				cell.border = thinBorder;
				if (esNivel1) {
					cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEEF4FF' } };
				} else if (esPar) {
					cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
				}
			});
		});

		widths.forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
		if (cols.length > 0) {
			ws.autoFilter = { from: { row: 1, column: 1 }, to: { row: 1, column: cols.length } };
		}
	}

	// ✅ Exportación multi-hoja a .xlsx real con estilos corporativos SIC (ej. reportes con varias pestañas)
	window.sicDescargarExcelMultiHoja = function (hojas, nombreArchivo) {
		if (!hojas || !hojas.length) { return; }
		if (typeof ExcelJS === 'undefined') {
			sicToast('No se pudo cargar el generador ExcelJS', 'error');
			return;
		}

		var archivo = (nombreArchivo || 'reporte_sic') + '.xlsx';
		abrircargando('Generando archivo Excel (.xlsx)…');

		setTimeout(function () {
			try {
				var wb = new ExcelJS.Workbook();
				wb.creator = 'SIC - Sistema Integral Contable';
				wb.created = new Date();

				hojas.forEach(function (h) {
					if (h && h.tabla) {
						_sicLlenarHojaExcel(wb, h.tabla, h.nombre || 'Datos');
					}
				});

				wb.xlsx.writeBuffer().then(function (buffer) {
					var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
					var url = window.URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = url;
					a.download = archivo;
					document.body.appendChild(a);
					a.click();
					document.body.removeChild(a);
					window.URL.revokeObjectURL(url);
					cerrarcargando();
					sicToast('Excel (.xlsx) generado correctamente');
				}).catch(function (err) {
					cerrarcargando();
					sicToast('Error al generar Excel: ' + (err.message || err), 'error');
				});
			} catch (err) {
				cerrarcargando();
				sicToast('Error al generar Excel: ' + (err.message || err), 'error');
			}
		}, 100);
	};

	// ✅ Keep-Alive silencioso de sesión y sincronización de token CSRF (cada 15 min o al volver a la pestaña)
	if (window.jQuery && document.getElementById('token')) {
		var _sicLastKeepAlive = Date.now();
		var _sicKeepAliveIntervalMs = 15 * 60 * 1000;
		var _sicKeepAliveTimer = null;

		var _sicEnviarKeepAlive = function () {
			_sicLastKeepAlive = Date.now();
			var url = (window.baseUrl || '').replace(/\/$/, '') + '/keep-alive';
			$.ajax({
				url: url,
				method: 'GET',
				dataType: 'json',
				cache: false
			}).done(function (res) {
				if (res && res.csrf) {
					$('meta[name="csrf-token"]').attr('content', res.csrf);
					$('#token').val(res.csrf);
					$('input[name="_token"]').val(res.csrf);
				}
			}).fail(function (xhr) {
				if (xhr && (xhr.status === 401 || xhr.status === 419)) {
					if (_sicKeepAliveTimer) {
						clearInterval(_sicKeepAliveTimer);
						_sicKeepAliveTimer = null;
					}
				}
			});
		};

		_sicKeepAliveTimer = setInterval(_sicEnviarKeepAlive, _sicKeepAliveIntervalMs);

		document.addEventListener('visibilitychange', function () {
			if (document.visibilityState === 'visible' && (Date.now() - _sicLastKeepAlive) > (10 * 60 * 1000)) {
				_sicEnviarKeepAlive();
			}
		});
	}

})();

document.addEventListener("DOMContentLoaded", function () {
	const forms = document.querySelectorAll('.frmcargando');

	forms.forEach(function (form) {
		form.addEventListener('submit', function (event) {
			if (!form.checkValidity()) {
				event.preventDefault();
				event.stopPropagation();
			} else {
				// Si la validaciÃ³n pasa, mostramos el loading
				abrircargando("Procesando la informaciÃ³n");
			}

			form.classList.add('was-validated');
		}, false);
	});
});
