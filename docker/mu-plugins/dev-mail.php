<?php
/**
 * Plugin Name: Dev mail
 * Description: Sends every email to Mailpit (http://localhost:8892), from wordpress@example.com because PHPMailer refuses wordpress@localhost. Only for the Docker dev site.
 */

add_action(
	'phpmailer_init',
	static function ( $mailer ): void {
		$mailer->isSMTP();
		$mailer->Host     = 'mail';
		$mailer->Port     = 1025;
		$mailer->SMTPAuth = false;
	}
);

add_filter( 'wp_mail_from', static fn() => 'wordpress@example.com' );
