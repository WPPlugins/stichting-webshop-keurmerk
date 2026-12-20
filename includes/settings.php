<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function webshop_keurmerk_default_options() {
    return array(
        'member_id'   => '',
        'widget_code' => '',
        'show_footer' => 1,
        'invite_api_key'  => '',
        'invite_statuses' => array( 'completed' ),
        'invite_language' => 'auto',
    );
}

add_action( 'admin_menu', 'webshop_keurmerk_admin_menu' );
function webshop_keurmerk_admin_menu() {
    add_options_page(
        __( 'Webshop Keurmerk', 'stichting-webshop-keurmerk' ),
        __( 'Webshop Keurmerk', 'stichting-webshop-keurmerk' ),
        'manage_options',
        'webshop-keurmerk',
        'webshop_keurmerk_render_settings_page'
    );
}

add_action( 'admin_init', 'webshop_keurmerk_register_settings' );
function webshop_keurmerk_register_settings() {
    register_setting(
        'webshop_keurmerk',
        'webshop_keurmerk_options',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'webshop_keurmerk_sanitize_options',
            'default'           => webshop_keurmerk_default_options(),
        )
    );
}

function webshop_keurmerk_sanitize_options( $input ) {
    $input = is_array( $input ) ? $input : array();
    $out   = webshop_keurmerk_default_options();

    $out['member_id'] = webshop_keurmerk_sanitize_member_id( isset( $input['member_id'] ) ? $input['member_id'] : '' );

    $raw                = isset( $input['widget_code'] ) ? (string) $input['widget_code'] : '';
    $out['widget_code'] = webshop_keurmerk_sanitize_widget_code( $raw );
    if ( '' !== trim( $raw ) && '' === $out['widget_code'] ) {
        add_settings_error(
            'webshop_keurmerk',
            'wk_widget_unsafe',
            __( 'De geplakte widgetcode kan niet veilig worden getoond en is daarom niet opgeslagen. Kopieer de code opnieuw uit je ledenportaal (Integratie) of neem contact op met Webshop Keurmerk.', 'stichting-webshop-keurmerk' )
        );
    }

    $out['show_footer'] = empty( $input['show_footer'] ) ? 0 : 1;

    $out['invite_api_key']  = webshop_keurmerk_sanitize_api_key( isset( $input['invite_api_key'] ) ? $input['invite_api_key'] : '' );
    $out['invite_language'] = webshop_keurmerk_sanitize_language_setting( isset( $input['invite_language'] ) ? $input['invite_language'] : 'auto' );
    $known                  = webshop_keurmerk_known_statuses();
    if ( $known ) {
        $out['invite_statuses'] = webshop_keurmerk_sanitize_statuses( isset( $input['invite_statuses'] ) ? $input['invite_statuses'] : array(), $known );
    } else {
        // Zonder WooCommerce staat het formulier er niet; bestaande keuze bewaren.
        $current                = get_option( 'webshop_keurmerk_options', array() );
        $out['invite_statuses'] = isset( $current['invite_statuses'] ) ? (array) $current['invite_statuses'] : $out['invite_statuses'];
    }
    return $out;
}

function webshop_keurmerk_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $options = get_option( 'webshop_keurmerk_options', webshop_keurmerk_default_options() );
    $options = is_array( $options ) ? array_merge( webshop_keurmerk_default_options(), $options ) : webshop_keurmerk_default_options();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Webshop Keurmerk', 'stichting-webshop-keurmerk' ); ?></h1>
        <p><?php esc_html_e( 'Vul je webshopnummer in om het keurmerklogo met een link naar jouw pagina op keurmerk.info te tonen. Plak daarnaast eventueel de widgetcode uit je ledenportaal (Integratie) om ook je reviews te laten zien.', 'stichting-webshop-keurmerk' ); ?></p>
        <?php if ( '' === $options['member_id'] ) : ?>
            <div class="notice notice-warning"><p><?php esc_html_e( 'Er is nog geen webshopnummer ingevuld. Zolang dit veld leeg is, toont de plugin niets op je site.', 'stichting-webshop-keurmerk' ); ?></p></div>
        <?php endif; ?>
        <form action="options.php" method="post">
            <?php settings_fields( 'webshop_keurmerk' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="wk_member_id"><?php esc_html_e( 'Webshopnummer', 'stichting-webshop-keurmerk' ); ?></label></th>
                    <td>
                        <input name="webshop_keurmerk_options[member_id]" id="wk_member_id" type="text" value="<?php echo esc_attr( $options['member_id'] ); ?>" class="regular-text" inputmode="numeric" />
                        <p class="description"><?php esc_html_e( 'Je vindt je webshopnummer in je ledenportaal onder Koppelingen. Let op: dit is niet je lidnummer. Alleen cijfers.', 'stichting-webshop-keurmerk' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wk_widget_code"><?php esc_html_e( 'Widgetcode (optioneel)', 'stichting-webshop-keurmerk' ); ?></label></th>
                    <td>
                        <textarea name="webshop_keurmerk_options[widget_code]" id="wk_widget_code" rows="6" class="large-text code"><?php echo esc_textarea( $options['widget_code'] ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'Plak hier de code uit je ledenportaal, onder Integratie. Onveilige code wordt automatisch verwijderd. Gebruik je de zijbalk- of popupcode in een WooCommerce-winkel, dan vult de plugin op elke productpagina zelf het artikelnummer in, zodat ook de beoordelingen van dat artikel te zien zijn.', 'stichting-webshop-keurmerk' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Automatisch tonen', 'stichting-webshop-keurmerk' ); ?></th>
                    <td>
                        <label for="wk_show_footer">
                            <input name="webshop_keurmerk_options[show_footer]" id="wk_show_footer" type="checkbox" value="1" <?php checked( 1, (int) $options['show_footer'] ); ?> />
                            <?php esc_html_e( 'Toon het keurmerk automatisch onderaan elke pagina (footer)', 'stichting-webshop-keurmerk' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'Liever zelf een plek kiezen? Gebruik de shortcode [webshop-keurmerk] of het blok "Webshop Keurmerk" in de editor.', 'stichting-webshop-keurmerk' ); ?></p>
                    </td>
                </tr>
            </table>
            <?php $known_statuses = webshop_keurmerk_known_statuses(); ?>
            <?php if ( $known_statuses ) : ?>
            <h2><?php esc_html_e( 'Review-uitnodigingen (optioneel)', 'stichting-webshop-keurmerk' ); ?></h2>
            <p><?php esc_html_e( 'Maak in je ledenportaal op keurmerk.info (Koppelingen, tabblad Api sleutel) een API-sleutel aan met als doel "Handmatig" en plak hem hieronder. Krijgt een bestelling een van de gekozen statussen, dan geeft de plugin het e-mailadres van de klant en het eerste artikel van de bestelling (artikelnummer en naam) door aan Webshop Keurmerk, dat de uitnodiging verstuurt met de wachttijd uit je ledenportaal. Elke bestelling krijgt hooguit één uitnodiging. Leeg laten betekent geen uitnodigingen. Vermeld dit in je privacyverklaring.', 'stichting-webshop-keurmerk' ); ?></p>
            <div class="notice notice-info inline"><p><?php esc_html_e( 'Gebruik je al de WooCommerce-webhook uit je ledenportaal voor review-uitnodigingen? Laat dan het veld API-sleutel hieronder leeg. Anders kan je klant voor dezelfde bestelling twee uitnodigingen krijgen.', 'stichting-webshop-keurmerk' ); ?></p></div>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="wk_invite_api_key"><?php esc_html_e( 'API-sleutel', 'stichting-webshop-keurmerk' ); ?></label></th>
                    <td><input name="webshop_keurmerk_options[invite_api_key]" id="wk_invite_api_key" type="text" value="<?php echo esc_attr( $options['invite_api_key'] ); ?>" class="regular-text" autocomplete="off" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Uitnodiging sturen bij status', 'stichting-webshop-keurmerk' ); ?></th>
                    <td>
                        <?php foreach ( $known_statuses as $status_key => $status_label ) : ?>
                            <?php $status_slug = webshop_keurmerk_strip_wc_prefix( $status_key ); ?>
                            <label style="display:block;margin-bottom:4px;">
                                <input type="checkbox" name="webshop_keurmerk_options[invite_statuses][]" value="<?php echo esc_attr( $status_slug ); ?>" <?php checked( in_array( $status_slug, (array) $options['invite_statuses'], true ) ); ?> />
                                <?php echo esc_html( $status_label ); ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wk_invite_language"><?php esc_html_e( 'Taal van de uitnodiging', 'stichting-webshop-keurmerk' ); ?></label></th>
                    <td>
                        <select name="webshop_keurmerk_options[invite_language]" id="wk_invite_language">
                            <option value="auto" <?php selected( 'auto', $options['invite_language'] ); ?>><?php esc_html_e( 'Automatisch: Nederlands voor factuuradres in Nederland of België, anders Engels', 'stichting-webshop-keurmerk' ); ?></option>
                            <option value="nl" <?php selected( 'nl', $options['invite_language'] ); ?>><?php esc_html_e( 'Altijd Nederlands', 'stichting-webshop-keurmerk' ); ?></option>
                            <option value="en" <?php selected( 'en', $options['invite_language'] ); ?>><?php esc_html_e( 'Altijd Engels', 'stichting-webshop-keurmerk' ); ?></option>
                        </select>
                    </td>
                </tr>
            </table>
            <?php endif; ?>
            <?php submit_button( __( 'Instellingen opslaan', 'stichting-webshop-keurmerk' ) ); ?>
        </form>
        <p><a href="https://www.keurmerk.info/installatie-en-implementatie-webshop-keurmerk/" target="_blank" rel="noopener"><?php esc_html_e( 'Hulp nodig? Bekijk de installatiepagina op keurmerk.info', 'stichting-webshop-keurmerk' ); ?></a></p>
    </div>
    <?php
}
