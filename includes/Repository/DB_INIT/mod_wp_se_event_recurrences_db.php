
<?php

if (!defined('ABSPATH')) {
    exit;
}

class SE_Database {

    /**
     * Aktuelle Datenbankversion des Plugins
     */
    const DB_VERSION = '1.2.0';

    /**
     * Datenbankupdates prüfen
     */
    public function check_database_version() {

        $installed_version = get_option(
            'se_event_manager_db_version',
            '0'
        );

        // Nur aktualisieren, wenn eine ältere Version installiert ist.
        if (version_compare(
            $installed_version,
            self::DB_VERSION,
            '>='
        )) {
            return;
        }

        // check DB vorhanden ggf. initialisieren
        require_once plugin_dir_path(__FILE__) . 'Check-se-event-db.php';
        new SE_Events_Database();

        // check ob 'recurrence_month_positions' in 'se_event_recurrences' db vorhanden ggf. initialisieren
        self::update_database_recurrence_month_positions();

    }

    /**
     * Datenbankstruktur aktualisieren
     */
    private function update_database_recurrence_month_positions() {

        global $wpdb;

        $table_name = $wpdb->prefix . 'se_event_recurrences';

        $column_name = 'recurrence_month_positions';

        /*
         * 1. Prüfen, ob die Tabelle existiert
         */
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $wpdb->esc_like($table_name)
            )
        );

        if ($table_exists !== $table_name) {
            // Tabelle existiert noch nicht.
            // Beim nächsten Aufruf erneut versuchen.
            return;
        }

        /*
         * 2. Prüfen, ob die Spalte bereits existiert
         */
        $column_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SHOW COLUMNS FROM `$table_name` LIKE %s",
                $column_name
            )
        );

        /*
         * 3. Spalte nur bei Bedarf hinzufügen
         */
        if (!$column_exists) {

            $result = $wpdb->query(
                "ALTER TABLE `$table_name`
                 ADD COLUMN `$column_name` VARCHAR(20) NULL"
            );

            // Bei einem SQL-Fehler kein Versionsupdate durchführen.
            if ($result === false) {

                error_log(
                    'SE Database Update fehlgeschlagen: '
                    . $wpdb->last_error
                );

                return;
            }
        }

        /*
         * 4. Datenbankversion speichern
         */
        update_option(
            'se_event_manager_db_version',
            self::DB_VERSION
        );

    }
}

/*
 * Datenbankprüfung beim Laden von WordPress ausführen
 */
add_action('plugins_loaded', function() {

    $database = new SE_Database();

    $database->check_database_version();

});
