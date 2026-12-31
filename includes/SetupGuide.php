<?php

namespace CollectionsDashboard;

final class SetupGuide {

	public const SLUG = 'collections-dashboard-guide';

	public const STEPS = array( 'welcome', 'people', 'content', 'address', 'done' );

	public const WHERE_ROLES_WORK_BY_DEFAULT = array(
		'editor'       => self::COLLECTIONS_ONLY,
		'author'       => self::COLLECTIONS_ONLY,
		'contributor'  => self::COLLECTIONS_ONLY,
		'shop_manager' => self::COLLECTIONS_AND_WORDPRESS,
	);

	public const COLLECTIONS_ONLY = 'collections';

	public const COLLECTIONS_AND_WORDPRESS = 'both';

	public const NO_COLLECTIONS = 'none';

	private const STATE_OPTION = 'wpcollections_setup_guide';

	private const OPEN_AFTER_ACTIVATION_OPTION = 'wpcollections_setup_guide_open';

	private const LAST_STEP = 4;

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function start(): void {
		add_option(
			self::STATE_OPTION,
			array(
				'step'     => 0,
				'finished' => false,
			),
			'',
			false
		);
		add_option( self::OPEN_AFTER_ACTIVATION_OPTION, '1', '', false );
	}

	public static function state(): array {
		$saved = get_option( self::STATE_OPTION, false );
		if ( ! is_array( $saved ) ) {
			return array(
				'step'     => self::LAST_STEP,
				'finished' => true,
			);
		}
		return array(
			'step'     => max( 0, min( self::LAST_STEP, (int) ( $saved['step'] ?? 0 ) ) ),
			'finished' => ! empty( $saved['finished'] ),
		);
	}

	public static function is_unfinished(): bool {
		return ! self::state()['finished'];
	}

	public static function remember_step( int $step ): void {
		$step_reached = max( self::state()['step'], max( 0, min( self::LAST_STEP, $step ) ) );
		update_option(
			self::STATE_OPTION,
			array(
				'step'     => $step_reached,
				'finished' => self::LAST_STEP === $step_reached || ! self::is_unfinished(),
			),
			false
		);
	}

	public static function finish(): void {
		update_option(
			self::STATE_OPTION,
			array(
				'step'     => self::state()['step'],
				'finished' => true,
			),
			false
		);
	}

	public static function where_role_works_by_default( string $role ): string {
		return self::WHERE_ROLES_WORK_BY_DEFAULT[ $role ] ?? self::NO_COLLECTIONS;
	}

	public static function where_role_works( array $role ): string {
		if ( empty( $role['access'] ) ) {
			return self::NO_COLLECTIONS;
		}
		return 'open' === $role['dashboard'] ? self::COLLECTIONS_AND_WORDPRESS : self::COLLECTIONS_ONLY;
	}

	public static function forget(): void {
		delete_option( self::STATE_OPTION );
		delete_option( self::OPEN_AFTER_ACTIVATION_OPTION );
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_hidden_page' ) );
		add_action( 'admin_init', array( $this, 'open_after_activation' ) );
	}

	public function add_hidden_page(): void {
		add_submenu_page( '', __( 'Set up Collections', 'collections-dashboard' ), '', Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
	}

	public function open_after_activation(): void {
		if ( ! get_option( self::OPEN_AFTER_ACTIVATION_OPTION ) || ! current_user_can( Role::ADMINISTER ) || wp_doing_ajax() || is_network_admin() ) {
			return;
		}
		delete_option( self::OPEN_AFTER_ACTIVATION_OPTION );
		$is_one_of_several_plugins_activated_at_once = isset( $_GET['activate-multi'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $is_one_of_several_plugins_activated_at_once || ! self::is_unfinished() ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot set up Collections.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'guide' );
	}
}
