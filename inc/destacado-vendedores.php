<?php
/**
 * Agregar botón "Destacar" en la tabla de productos de Dokan (versión React)
 * Funciona con Dokan Lite 5.0.1 y la nueva interfaz DataViews
 */
add_action( 'dokan_dashboard_content_after', 'islabeya_add_featured_button_dokan_react' );

function islabeya_add_featured_button_dokan_react() {
    if ( ! dokan_is_seller_dashboard() ) {
        return;
    }
    
    $current_page = isset( $_GET['page'] ) ? sanitize_text_field( $_GET['page'] ) : '';
    if ( $current_page !== 'products' ) {
        return;
    }
    ?>
    <script>
    (function() {
        'use strict';
        var NONCE = <?php echo wp_json_encode( wp_create_nonce( 'islabeya_featured' ) ); ?>;

        // Función para obtener el ID del producto desde la URL de edición
        function getProductIdFromRow(row) {
            var editLink = row.querySelector('a[href*="/edit"]');
            if (editLink) {
                var match = editLink.href.match(/products\/(\d+)\/edit/);
                if (match) return match[1];
            }
            return null;
        }
        
        // Función para verificar si un producto está destacado
        function isProductFeatured(row) {
            // Buscar si la fila tiene alguna clase o indicador de destacado
            // Por ahora, haremos una petición AJAX para obtener el estado real
            return false; // Por defecto, no destacado
        }
        
        // Función para agregar el botón a cada fila
        function addStarButtonsToRows() {
            var rows = document.querySelectorAll('.dataviews-view-table tbody tr');
            
            rows.forEach(function(row) {
                // Evitar duplicados
                if (row.querySelector('.islabeya-star-btn')) return;
                
                var productId = getProductIdFromRow(row);
                if (!productId) return;
                
                // Buscar la celda de acciones (última celda)
                var actionsCell = row.querySelector('td:last-child');
                if (!actionsCell) return;
                
                // Crear la celda para la estrella
                var starCell = document.createElement('td');
                starCell.className = 'dataviews-view-table__cell-featured islabeya-star-cell';
                starCell.style.cssText = 'text-align: center; vertical-align: middle; width: 50px;';
                
                // Crear el botón estrella
                var starBtn = document.createElement('button');
                starBtn.innerHTML = '☆';
                starBtn.className = 'islabeya-star-btn';
                starBtn.setAttribute('data-product-id', productId);
                starBtn.setAttribute('data-featured', 'no');
                starBtn.style.cssText = 'background: none; border: none; cursor: pointer; font-size: 18px; color: #ccc; transition: 0.2s;';
                
                // Eventos hover
                starBtn.onmouseenter = function() { this.style.transform = 'scale(1.2)'; };
                starBtn.onmouseleave = function() { this.style.transform = 'scale(1)'; };
                
                // Evento click
                starBtn.onclick = function(e) {
                    e.preventDefault();
                    var btn = this;
                    var productId = btn.getAttribute('data-product-id');
                    var isFeatured = btn.getAttribute('data-featured') === 'yes';
                    var newStatus = isFeatured ? 'no' : 'yes';
                    
                    btn.style.opacity = '0.5';
                    btn.disabled = true;
                    
                    fetch(dokan.ajaxurl || '<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            action: 'islabeya_toggle_product_featured',
                            product_id: productId,
                            featured: newStatus,
                            nonce: NONCE
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (newStatus === 'yes') {
                                btn.innerHTML = '★';
                                btn.style.color = '#ffc107';
                                btn.setAttribute('data-featured', 'yes');
                                btn.title = 'Quitar destacado';
                            } else {
                                btn.innerHTML = '☆';
                                btn.style.color = '#ccc';
                                btn.setAttribute('data-featured', 'no');
                                btn.title = 'Destacar';
                            }
                            // Mostrar notificación si existe
                            if (typeof dokan_sweetalert === 'function') {
                                dokan_sweetalert({ text: data.data.message, icon: 'success' });
                            }
                        } else {
                            alert(data.data.message || 'Error al actualizar');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error de conexión');
                    })
                    .finally(() => {
                        btn.style.opacity = '1';
                        btn.disabled = false;
                    });
                };
                
                starCell.appendChild(starBtn);
                
                // Insertar la celda antes de la celda de acciones
                actionsCell.parentNode.insertBefore(starCell, actionsCell);
            });
        }
        
        // Función para obtener el estado inicial de los productos destacados
        // Solo se pide el estado de los productos que aún no se han pedido: los cambios que hace este código en la
        // tabla disparan el observador y, sin esto, se pedía otra vez en bucle (V-11, RF-055.CA2 de la spec 001).
        var asked = {};
        function loadFeaturedStatus() {
            var rows = document.querySelectorAll('.dataviews-view-table tbody tr');
            var productIds = [];

            rows.forEach(function(row) {
                var productId = getProductIdFromRow(row);
                if (productId && !asked[productId]) {
                    asked[productId] = true;
                    productIds.push(productId);
                }
            });

            if (productIds.length === 0) return;
            productIds = productIds.slice(0, 100);
            
            fetch(dokan.ajaxurl || '<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'islabeya_get_products_featured_status',
                    product_ids: JSON.stringify(productIds),
                    nonce: NONCE
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.statuses) {
                    rows.forEach(function(row) {
                        var productId = getProductIdFromRow(row);
                        if (productId && data.data.statuses[productId]) {
                            var starBtn = row.querySelector('.islabeya-star-btn');
                            if (starBtn && data.data.statuses[productId] === 'yes') {
                                starBtn.innerHTML = '★';
                                starBtn.style.color = '#ffc107';
                                starBtn.setAttribute('data-featured', 'yes');
                                starBtn.title = 'Quitar destacado';
                            }
                        }
                    });
                }
            })
            .catch(error => console.error('Error loading featured status:', error));
        }
        
        // Inicializar
        function init() {
            addStarButtonsToRows();
            loadFeaturedStatus();
        }
        
        // Observar cambios en la tabla (paginación, filtros)
        var observer = new MutationObserver(function() {
            addStarButtonsToRows();
            loadFeaturedStatus();
        });
        
        var tableContainer = document.querySelector('.dataviews-layout__container');
        if (tableContainer) {
            observer.observe(tableContainer, { childList: true, subtree: true });
        }
        
        // Ejecutar al cargar
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
    </script>
    <style>
        .islabeya-star-btn {
            background: none !important;
            border: none !important;
            cursor: pointer;
            font-size: 18px;
            transition: 0.2s;
        }
        .islabeya-star-btn:disabled {
            opacity: 0.5;
            cursor: wait;
        }
        .islabeya-star-cell {
            width: 50px;
            text-align: center;
        }
    </style>
    <?php
}

/*
 * Destacado del vendedor (RF-055 de la spec 001, ACLARAR-54): solo ordena su tienda ("Más relevantes", T037).
 * Se guarda en el metadato _islabeya_vendor_featured ("yes" o ausente), nunca en el destacado global de
 * WooCommerce, que queda para el administrador. Las dos acciones piden sesión de vendedor, el nonce
 * islabeya_featured y que el producto sea suyo (D11).
 */

const ISLABEYA_VENDOR_FEATURED_META = '_islabeya_vendor_featured';

/**
 * Comprueba sesión de vendedor y nonce; si no, responde con error y termina.
 */
function islabeya_featured_check_request() {
	if ( ! is_user_logged_in() || ! function_exists( 'dokan_is_user_seller' ) || ! dokan_is_user_seller( get_current_user_id() ) ) {
		wp_send_json_error( array( 'message' => __( 'No tienes permiso para realizar esta acción.', 'temaislabeya' ) ), 403 );
	}
	if ( ! check_ajax_referer( 'islabeya_featured', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'La sesión ha caducado. Recarga la página e inténtalo de nuevo.', 'temaislabeya' ) ), 403 );
	}
}

/**
 * Marca o desmarca un producto propio como destacado de la tienda. Idempotente: recibe el valor final.
 */
function islabeya_ajax_toggle_product_featured() {
	islabeya_featured_check_request();
	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificado en islabeya_featured_check_request().
	$featured   = isset( $_POST['featured'] ) ? sanitize_key( wp_unslash( $_POST['featured'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificado arriba.
	if ( ! $product_id || ! in_array( $featured, array( 'yes', 'no' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Datos no válidos.', 'temaislabeya' ) ), 400 );
	}
	$product = wc_get_product( $product_id );
	if ( ! $product || (int) get_post_field( 'post_author', $product_id ) !== get_current_user_id() ) {
		wp_send_json_error( array( 'message' => __( 'Este producto no es de tu tienda.', 'temaislabeya' ) ), 403 );
	}
	if ( 'yes' === $featured ) {
		update_post_meta( $product_id, ISLABEYA_VENDOR_FEATURED_META, 'yes' );
	} else {
		delete_post_meta( $product_id, ISLABEYA_VENDOR_FEATURED_META );
	}
	wp_send_json_success(
		array(
			'message'  => 'yes' === $featured ? __( 'Producto destacado en tu tienda', 'temaislabeya' ) : __( 'El producto ya no está destacado', 'temaislabeya' ),
			'featured' => $featured,
		)
	);
}
add_action( 'wp_ajax_islabeya_toggle_product_featured', 'islabeya_ajax_toggle_product_featured' );

/**
 * Estado de destacado de hasta 100 productos propios.
 */
function islabeya_ajax_get_products_featured_status() {
	islabeya_featured_check_request();
	$raw = isset( $_POST['product_ids'] ) ? json_decode( wp_unslash( $_POST['product_ids'] ), true ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verificado arriba; se sanea con absint.
	if ( ! is_array( $raw ) || ! $raw || count( $raw ) > 100 ) {
		wp_send_json_error( array( 'message' => __( 'Datos no válidos.', 'temaislabeya' ) ), 400 );
	}
	$statuses = array();
	foreach ( array_unique( array_filter( array_map( 'absint', $raw ) ) ) as $product_id ) {
		if ( (int) get_post_field( 'post_author', $product_id ) === get_current_user_id() && 'product' === get_post_type( $product_id ) ) {
			$statuses[ $product_id ] = 'yes' === get_post_meta( $product_id, ISLABEYA_VENDOR_FEATURED_META, true ) ? 'yes' : 'no';
		}
	}
	wp_send_json_success( array( 'statuses' => $statuses ) );
}
add_action( 'wp_ajax_islabeya_get_products_featured_status', 'islabeya_ajax_get_products_featured_status' );

/**
 * Paso de migración (RF-055.CA3, migración 3; DT-21): los productos destacados hoy cuyo autor es vendedor
 * reciben _islabeya_vendor_featured = yes. El destacado global no se toca: lo decide el aprobador (TE).
 *
 * @return bool true: terminado.
 */
function islabeya_migrate_vendor_featured() {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage -- migración única; los destacados son pocos.
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- migración única.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => 'featured',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		$author = get_userdata( (int) get_post_field( 'post_author', $id ) );
		if ( $author && in_array( 'seller', (array) $author->roles, true ) ) {
			update_post_meta( $id, ISLABEYA_VENDOR_FEATURED_META, 'yes' );
		}
	}
	return true;
}
