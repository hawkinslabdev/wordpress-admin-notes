<?php

class ATNSaveTest extends WP_UnitTestCase {
    public function test_subscriber_cannot_save_notes() {
        wp_set_current_user( self::factory()->user->create( [ 'role' => 'subscriber' ] ) );
        update_option( ATN_Dashboard_Widget::OPTION_NAME, 'original' );
        $request = new WP_REST_Request( 'POST', '/atn/v1/save' );
        $request->set_param( 'content', 'draft' );

        $this->assertSame( 403, rest_do_request( $request )->get_status() );
        $this->assertSame( 'original', get_option( ATN_Dashboard_Widget::OPTION_NAME ) );
    }

    public function test_stale_draft_cannot_replace_newer_note() {
        wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
        $request = new WP_REST_Request( 'POST', '/atn/v1/save' );
        $request->set_param( 'revision', hash( 'sha256', 'original' ) );
        $request->set_param( 'content', 'draft' );
        update_option( ATN_Dashboard_Widget::OPTION_NAME, 'newer' );

        $this->assertSame( 409, rest_do_request( $request )->get_status() );
        $this->assertSame( 'newer', get_option( ATN_Dashboard_Widget::OPTION_NAME ) );

        $request->set_param( 'revision', hash( 'sha256', 'newer' ) );
        $this->assertSame( 200, rest_do_request( $request )->get_status() );
        $this->assertSame( 'draft', get_option( ATN_Dashboard_Widget::OPTION_NAME ) );
    }
}
