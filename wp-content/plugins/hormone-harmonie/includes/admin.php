<?php
defined( 'ABSPATH' ) || exit;
add_action( 'admin_menu', function () {
    add_menu_page( 'Hormone & Harmonie', 'Hormone & Harmonie', 'manage_options', 'hh-foundations', 'hh_render_foundations', 'dashicons-heart', 58 );
} );
add_action( 'admin_post_hh_setup_foundations', function () {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Accès refusé.', '', array( 'response' => 403 ) ); }
    check_admin_referer( 'hh_setup_foundations' );
    $result = hh_setup_foundations();
    if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), 'Initialisation interrompue', array( 'back_link' => true ) ); }
    wp_safe_redirect( admin_url( 'admin.php?page=hh-foundations&prepared=1' ) );
    exit;
} );
function hh_render_foundations() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $pages = get_option( 'hh_page_ids', array() );
    ?>
    <div class="wrap"><h1>Hormone &amp; Harmonie</h1>
    <p>Fondations du site — version <?php echo esc_html( HH_CORE_VERSION ); ?>.</p>
    <?php if ( isset( $_GET['prepared'] ) && '1' === $_GET['prepared'] ) : ?>
    <div class="notice notice-success"><p>Les fondations ont été préparées.</p></div>
    <?php endif; ?>
    <p>Cette action prépare les pages et menus et fixe la devise en euros. Les pages éditoriales nouvelles restent en brouillon jusqu’à leur réalisation.</p>
    <p>Effectuez une sauvegarde de la base avant l’initialisation. Les produits, les images, les paiements et les e-mails seront traités dans les blocs suivants.</p>
    <?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
    <div class="notice notice-warning"><p>WooCommerce doit être actif pour continuer.</p></div>
    <?php else : ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="hh_setup_foundations">
    <?php wp_nonce_field( 'hh_setup_foundations' ); submit_button( 'Préparer les pages et menus' ); ?>
    </form>
    <?php endif; ?>
    <table class="widefat striped"><thead><tr><th>Page</th><th>État</th></tr></thead><tbody>
    <?php foreach ( hh_page_definitions() as $key => $definition ) : $id = $pages[ $key ] ?? 0; ?>
    <tr><td><?php echo esc_html( $definition[0] ); ?></td><td>
    <?php if ( $id && get_post( $id ) ) : ?>
    <a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Modifier</a> — <?php echo esc_html( get_post_status( $id ) ); ?>
    <?php else : ?>À préparer<?php endif; ?>
    </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php
}

