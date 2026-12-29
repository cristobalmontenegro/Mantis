<?php
class CustomReportsPlugin extends MantisPlugin {
    function register() {
        $this->name = 'Custom Reports';
        $this->description = 'Reportes SQL personalizados.';
        $this->page = 'config_page';
        $this->version = '2.1.1';
        $this->requires = array( 'MantisCore' => '2.0.0' );
        $this->author = 'Cristobal Montenegro / Based on the work of Vincent Sels';
    }

    function hooks() {
        return array( 
            'EVENT_MENU_MAIN' => 'custom_report_menu',
            'EVENT_LAYOUT_RESOURCES' => 'resources' // Nuevo hook para cargar el JS
        );
    }

    function config() {
        return array(
            'admin_threshold' => ADMINISTRATOR,
            'view_custom_reports_threshold' => DEVELOPER,
        );
    }

    function install() {
        // MantisBT retains schema versions across uninstall/reinstall.
        if ( (int)plugin_config_get( 'schema', -1 ) >= 0 && !db_table_exists( plugin_table( 'reports' ) ) ) {
            plugin_config_set( 'schema', -1 );
        }
        return true;
    }

    function schema() {
        return array(
            0 => array( 'UpdateFunction', 'customreports_create_reports_table' ),
        );
    }

    function init() {
        require_once( __DIR__ . DIRECTORY_SEPARATOR . 'CustomReports.API.php' );
        require_once( __DIR__ . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'html_api.php' );
    }

    function resources() {
        // Esto inserta el archivo JS de forma segura para el CSP
        return '<script type="text/javascript" src="' . htmlspecialchars( plugin_file( 'custom_reports.js' ), ENT_QUOTES, 'UTF-8' ) . '"></script>';
    }

    public function custom_report_menu( $p_event ) {
        if ( access_has_global_level( plugin_config_get( 'view_custom_reports_threshold' ) ) ) {
            return array(
                array(
                    'title' => plugin_lang_get( 'custom_reports' ),
                    'url' => plugin_page( 'custom_reports_page', false ),
                    'icon' => 'fa-file-text-o',
                ),
            );
        }
    }
}

// MantisBT calls install_<name> for an UpdateFunction before plugin init().
function install_customreports_create_reports_table() {
    global $g_db;

    $t_table = plugin_table( 'reports' );
    // Earlier installations may already have a manually created reports table.
    if ( db_table_exists( $t_table ) ) {
        return 2;
    }

    $t_dict = NewDataDictionary( $g_db );
    $t_sql = $t_dict->CreateTableSQL( $t_table, "
        id              I       UNSIGNED NOTNULL AUTOINCREMENT PRIMARY,
        name            C(255)  NOTNULL,
        view_threshold  I2      NOTNULL DEFAULT '" . ADMINISTRATOR . "',
        query           XL      NOTNULL,
        include_period  L       NOTNULL DEFAULT '0'
    " );
    return $t_dict->ExecuteSQLArray( $t_sql );
}
