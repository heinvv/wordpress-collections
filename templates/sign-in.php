<?php
/**
 * @var array  $state
 * @var string $nonce_action
 */

defined( 'ABSPATH' ) || exit;

$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
$titles    = array(
	'sign-in'         => __( 'Manage your content', 'wordpress-collections' ),
	'forgot-password' => __( 'Ask for a new password', 'wordpress-collections' ),
	'choose-password' => __( 'Choose your password', 'wordpress-collections' ),
	'no-access'       => __( 'You have no access here', 'wordpress-collections' ),
);
$view      = $state['view'];
$icon_url  = get_site_icon_url( 96 );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $titles[ $view ] . ' | ' . $site_name ); ?></title>
	<?php wp_site_icon(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( plugins_url( 'build/app.css', WORDPRESS_COLLECTIONS_FILE ) . '?v=' . WORDPRESS_COLLECTIONS_VERSION ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( plugins_url( 'templates/sign-in.css', WORDPRESS_COLLECTIONS_FILE ) . '?v=' . filemtime( __DIR__ . '/sign-in.css' ) ); ?>">
</head>
<body>
	<header>
		<?php if ( $icon_url ) : ?>
			<img src="<?php echo esc_url( $icon_url ); ?>" alt="" width="32" height="32">
		<?php else : ?>
			<span class="mark" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $site_name, 0, 1 ) ) ); ?></span>
		<?php endif; ?>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $site_name ); ?></a>
	</header>
	<main>
		<h1><?php echo esc_html( $titles[ $view ] ); ?></h1>
		<?php if ( ! empty( $state['error'] ) ) : ?>
			<p class="notice error" role="alert"><?php echo esc_html( $state['error'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $state['message'] ) ) : ?>
			<p class="notice" role="status"><?php echo esc_html( $state['message'] ); ?></p>
		<?php endif; ?>

		<?php if ( 'no-access' === $view ) : ?>
			<p><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'You are signed in as %s. Ask the administrator of this site for access.', 'wordpress-collections' ), wp_get_current_user()->display_name ) ); ?></p>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( $state['url'] . '/sign-out', 'wpcollections_sign_out' ) ); ?>"><?php esc_html_e( 'Sign in as someone else', 'wordpress-collections' ); ?></a>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( $state['url'] . '/' . $view ); ?>">
				<?php wp_nonce_field( $nonce_action, '_wpnonce', false ); ?>
				<?php if ( 'choose-password' === $view ) : ?>
					<input type="hidden" name="key" value="<?php echo esc_attr( $state['key'] ); ?>">
					<input type="hidden" name="login" value="<?php echo esc_attr( $state['login'] ); ?>">
					<div class="field">
						<label for="password"><?php esc_html_e( 'New password', 'wordpress-collections' ); ?></label>
						<input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required autofocus aria-describedby="password-hint">
						<span id="password-hint"><?php esc_html_e( 'At least 12 characters. A short sentence works well.', 'wordpress-collections' ); ?></span>
					</div>
					<button type="submit"><?php esc_html_e( 'Save password', 'wordpress-collections' ); ?></button>
				<?php else : ?>
					<div class="field">
						<label for="login"><?php esc_html_e( 'Email or username', 'wordpress-collections' ); ?></label>
						<input id="login" name="login" type="text" autocomplete="username" autocapitalize="none" value="<?php echo esc_attr( $state['login'] ); ?>" required autofocus>
					</div>
					<?php if ( 'sign-in' === $view ) : ?>
						<div class="field">
							<div class="label-row">
								<label for="password"><?php esc_html_e( 'Password', 'wordpress-collections' ); ?></label>
								<a href="<?php echo esc_url( $state['url'] . '/forgot-password' ); ?>"><?php esc_html_e( 'Forgot it?', 'wordpress-collections' ); ?></a>
							</div>
							<input id="password" name="password" type="password" autocomplete="current-password" required>
						</div>
						<label class="checkbox"><input type="checkbox" name="remember" value="1"> <?php esc_html_e( 'Keep me signed in', 'wordpress-collections' ); ?></label>
						<button type="submit"><?php esc_html_e( 'Sign in', 'wordpress-collections' ); ?></button>
					<?php else : ?>
						<button type="submit"><?php esc_html_e( 'Send me a link', 'wordpress-collections' ); ?></button>
						<a class="button quiet" href="<?php echo esc_url( $state['url'] . '/sign-in' ); ?>"><?php esc_html_e( 'Back to sign in', 'wordpress-collections' ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</main>
	<footer><?php echo esc_html( preg_replace( '#^https?://#', '', $state['url'] ) ); ?></footer>
</body>
</html>
