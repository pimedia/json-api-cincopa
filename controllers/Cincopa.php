<?php
/*
Controller name: Cincopa
Controller description: Cincopa Media RESTful Listing for any user
 Controller Author: Ali Qureshi
  Controller Author Twitter: @parorrey
  Controller Author Website: parorrey.com
  2019-05-25
  Updated: 2026-06-19 — WP 7.0 / PHP 8.0 compatibility
*/

class JSON_API_Cincopa_Controller {

    public function albums() {
        global $json_api, $wpdb;

        if ( ! $json_api->query->user_id ) {
            $json_api->error( __( 'You must include a "user_id" var in your request.', 'json-api-cincopa' ) );
        } else {
            $user_id = absint( $json_api->query->user_id );
        }

        $order = ( $json_api->query->sort ) ? 'DESC' : 'ASC';

        $oReturn    = new stdClass();
        $table_name = $wpdb->base_prefix . 'bp_cp_galleries';

        $sql     = $wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE uID = %d AND status = '1' ORDER BY ID {$order}",
            $user_id
        );
        $results = $wpdb->get_results( $sql );

        foreach ( $results as $k ) {
            $aTemp                = new stdClass();
            $aTemp->fid           = $k->fID;
            $aTemp->title         = $k->gal_title;
            $aTemp->thumbnail     = 'https://www.cincopa.com/media-platform/api/thumb.aspx?fid=' . rawurlencode( $k->fID );
            $aTemp->date_modified = $k->dateModified;

            $oReturn->albums[] = $aTemp;
        }

        return $oReturn;
    }

    public function album_items() {
        global $json_api;

        if ( ! $json_api->query->fid ) {
            $json_api->error( __( 'You must include a "fid" var in your request.', 'json-api-cincopa' ) );
        } else {
            $fid = sanitize_text_field( $json_api->query->fid );
        }

        $oReturn = new stdClass();

        $format_param = isset( $json_api->query->format ) ? $json_api->query->format : '';
        if ( 'flv' === $format_param ) {
            $format = '';
        } elseif ( 'mp4' === $format_param ) {
            $format = '&content=d:mp4_hd';
        } else {
            $format = '&content=d:original';
        }

        $url = 'https://www.cincopa.com/media-platform/runtime/xspf.aspx?fid=' . rawurlencode( $fid ) . $format;

        $response = wp_remote_get( $url, array( 'timeout' => 15 ) );

        if ( is_wp_error( $response ) ) {
            $json_api->error( __( 'Could not retrieve album items from Cincopa.', 'json-api-cincopa' ) );
            return $oReturn;
        }

        $body = wp_remote_retrieve_body( $response );

        if ( empty( $body ) ) {
            return $oReturn;
        }

        // Suppress libxml errors; handle them manually.
        libxml_use_internal_errors( true );
        $xml = simplexml_load_string( $body );
        libxml_clear_errors();

        if ( false === $xml ) {
            $json_api->error( __( 'Could not parse album XML from Cincopa.', 'json-api-cincopa' ) );
            return $oReturn;
        }

        foreach ( $xml->trackList->track as $item ) {
            $tmp              = new stdClass();
            $tmp->title       = trim( (string) $item->title );
            $tmp->description = trim( (string) $item->annotation );
            $tmp->image       = trim( (string) $item->image );
            $tmp->content     = trim( (string) $item->location );

            $oReturn->items[] = $tmp;
        }

        return $oReturn;
    }
}
