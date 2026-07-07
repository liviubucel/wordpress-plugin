<?php
/**
 * DNS Editor functionality
 *
 * @package ZebraByte CloudHOSO
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function zebrabyte_hs_enom_dns_editor($domain_name) {
    $enom_integration = ZebraByte_HS_Enom_Integration();
    $ns_info = $enom_integration->zebrabyte_hs_enom_api_request('GetDNS', $domain_name);

    $current_nameservers = isset($ns_info->dns) ? (array)$ns_info->dns : [];
   

    $dns_records = $enom_integration->zebrabyte_hs_enom_api_request('GetHosts', $domain_name);


    // Enqueue the CSS
    wp_enqueue_style('zebrabyte-hs-dns-editor-css', plugin_dir_url(dirname(__FILE__)) . 'assets/css/dns-editor.css', array(), ZEBRABYTE_HS_VERSION);
    
    // Enqueue the JS
    wp_enqueue_script('zebrabyte-hs-dns-editor-js', plugin_dir_url(dirname(__FILE__)) . 'assets/js/dns-editor.js', array('jquery'), ZEBRABYTE_HS_VERSION, true);

    // Localize the script
    wp_localize_script('zebrabyte-hs-dns-editor-js', 'zebrabyte_hs_dns_editor_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('zebrabyte_hs_dns_editor_nonce'),
        'domain_name' => $domain_name,
        'current_nameservers' => array_values($current_nameservers), // Pass current nameservers to JS
        'i18n' => array(
            'nameservers_updated' => __('Nameservers updated successfully', 'zebrabyte-hosting-suite'),
            'error_updating_nameservers' => __('Error updating nameservers:', 'zebrabyte-hosting-suite'),
            'confirm_delete' => __('Are you sure you want to delete this record?', 'zebrabyte-hosting-suite'),
            'dns_record_updated' => __('DNS record updated successfully', 'zebrabyte-hosting-suite'),
            'error_updating_dns' => __('Error updating DNS record:', 'zebrabyte-hosting-suite'),
            'error_occurred' => __('An error occurred while updating the DNS record', 'zebrabyte-hosting-suite'),
        ),
    ));
   
    ?>
   
        <div class="zebrabyte-hs-dns-editor-card">
            
            <div id="zebrabyte-hs-dns-editor-notification" class="zebrabyte-hs-dns-editor-hidden"></div>
            
            <div class="zebrabyte-hs-dns-editor-mb-4">
                <h2 class="zebrabyte-hs-dns-editor-subtitle"><?php esc_html_e( 'Current Nameservers', 'zebrabyte-hosting-suite' ); ?></h2>
                <ul id="current-nameservers" class="zebrabyte-hs-dns-editor-nameservers">
                    <?php foreach ($current_nameservers as $ns): ?>
                        <li><?php echo esc_html($ns); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button id="edit-nameservers" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-secondary"><?php esc_html_e( 'Edit Nameservers', 'zebrabyte-hosting-suite' ); ?></button>
            </div>

            <div id="nameserver-form" class="zebrabyte-hs-dns-editor-form zebrabyte-hs-dns-editor-hidden">
                <form id="update-nameservers-form">
                    <?php

                    for ($i = 0; $i < 4; $i++):
                        $current_ns = isset($current_nameservers[$i]) ? (string)$current_nameservers[$i] : '';

                    ?>
                        <div class="zebrabyte-hs-dns-editor-form-group">
                            <label for="nameserver-<?php echo absint( $i + 1 ); ?>"><?php 
                            /* translators: %d: nameserver number */
                            printf( esc_html__( 'Nameserver %d', 'zebrabyte-hosting-suite' ), absint( $i + 1 ) ); ?></label>
                            <input type="text" id="nameserver-<?php echo absint( $i + 1 ); ?>" name="nameservers[]" class="zebrabyte-hs-dns-editor-form-control" value="<?php echo esc_attr($current_ns); ?>">
                        </div>
                    <?php endfor; ?>
                    <div class="zebrabyte-hs-dns-editor-form-actions">
                        <button type="submit" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-primary"><?php esc_html_e('Update Nameservers', 'zebrabyte-hosting-suite'); ?></button>
                        <button type="button" id="cancel-nameservers" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-secondary"><?php esc_html_e('Cancel', 'zebrabyte-hosting-suite'); ?></button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="zebrabyte-hs-dns-editor-card">
            <h2 class="zebrabyte-hs-dns-editor-subtitle"><?php esc_html_e( 'DNS Records', 'zebrabyte-hosting-suite' ); ?></h2>
            <table class="zebrabyte-hs-dns-editor-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Type', 'zebrabyte-hosting-suite' ); ?></th>
                        <th><?php esc_html_e( 'Name', 'zebrabyte-hosting-suite' ); ?></th>
                        <th><?php esc_html_e( 'Value', 'zebrabyte-hosting-suite' ); ?></th>
                        <th><?php esc_html_e( 'MX Pref', 'zebrabyte-hosting-suite' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'zebrabyte-hosting-suite' ); ?></th>
                    </tr>
                </thead>
                <tbody id="dns-records">
                    <?php
                    if (isset($dns_records->host)) {
                        foreach ($dns_records->host as $record) {
                            $record_type = isset($record->type) ? (string)$record->type : '';
                            $record_name = isset($record->name) ? (string)$record->name : '';
                            $record_address = isset($record->address) ? (string)$record->address : '';
                            $record_mxpref = isset($record->mxpref) ? (string)$record->mxpref : '';

                            echo '<tr>';
                            echo '<td>' . esc_html($record_type) . '</td>';
                            echo '<td>' . esc_html($record_name) . '</td>';
                            echo '<td>' . esc_html($record_address) . '</td>';
                            echo '<td>' . ($record_type === 'MX' ? esc_html($record_mxpref) : '') . '</td>';
                            echo '<td class="zebrabyte-hs-dns-editor-actions">';
                            echo '<button class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-secondary edit-record" data-type="' . esc_attr($record_type) . '" data-name="' . esc_attr($record_name) . '" data-address="' . esc_attr($record_address) . '" data-mxpref="' . esc_attr($record_mxpref) . '">' . esc_html__( 'Edit', 'zebrabyte-hosting-suite' ) . '</button>';
                            echo '<button class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-danger delete-record" data-type="' . esc_attr($record_type) . '" data-name="' . esc_attr($record_name) . '" data-address="' . esc_attr($record_address) . '">' . esc_html__( 'Delete', 'zebrabyte-hosting-suite' ) . '</button>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    }
                    ?>
                </tbody>
            </table>

            <button id="add-record" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-primary"><?php esc_html_e( 'Add New Record', 'zebrabyte-hosting-suite' ); ?></button>

            <div id="record-form" class="zebrabyte-hs-dns-editor-form zebrabyte-hs-dns-editor-hidden">
                <form id="dns-record-form">
                    <input type="hidden" id="form-mode" value="add">
                    <input type="hidden" id="old-host-name" value="">
                    <input type="hidden" id="old-address" value="">
                    
                    <div class="zebrabyte-hs-dns-editor-form-group">
                        <label for="record-type"><?php esc_html_e( 'Record Type', 'zebrabyte-hosting-suite' ); ?></label>
                        <select id="record-type" class="zebrabyte-hs-dns-editor-form-control">
                            <option value="A"><?php esc_html_e( 'A', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="AAAA"><?php esc_html_e( 'AAAA', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="CNAME"><?php esc_html_e( 'CNAME', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="MX"><?php esc_html_e( 'MX', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="TXT"><?php esc_html_e( 'TXT', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="SRV"><?php esc_html_e( 'SRV', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="CAA"><?php esc_html_e( 'CAA', 'zebrabyte-hosting-suite' ); ?></option>
                        </select>
                    </div>
                    
                    <div class="zebrabyte-hs-dns-editor-form-group">
                        <label for="host-name"><?php esc_html_e( 'Hostname', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="text" id="host-name" placeholder="<?php esc_attr_e( 'Hostname', 'zebrabyte-hosting-suite' ); ?>" class="zebrabyte-hs-dns-editor-form-control">
                    </div>
                    
                    <div class="zebrabyte-hs-dns-editor-form-group">
                        <label for="address"><?php esc_html_e( 'Value', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="text" id="address" placeholder="<?php esc_attr_e( 'Value', 'zebrabyte-hosting-suite' ); ?>" class="zebrabyte-hs-dns-editor-form-control">
                    </div>
                    
                    <div class="zebrabyte-hs-dns-editor-form-group" id="mx-pref-group" style="display: none;">
                        <label for="mx-pref"><?php esc_html_e( 'MX Preference', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="number" id="mx-pref" placeholder="<?php esc_attr_e( 'MX Preference', 'zebrabyte-hosting-suite' ); ?>" class="zebrabyte-hs-dns-editor-form-control">
                    </div>
                    
                    <div class="zebrabyte-hs-dns-editor-form-actions">
                        <button type="submit" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-primary"><?php esc_html_e( 'Save Record', 'zebrabyte-hosting-suite' ); ?></button>
                        <button type="button" id="cancel-record" class="zebrabyte-hs-dns-editor-btn zebrabyte-hs-dns-editor-btn-secondary"><?php esc_html_e( 'Cancel', 'zebrabyte-hosting-suite' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
    

    <?php
}
