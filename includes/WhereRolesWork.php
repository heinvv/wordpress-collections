<?php

namespace CollectionsDashboard;

final class WhereRolesWork {

	public const COLLECTIONS_ONLY = 'collections';

	public const COLLECTIONS_AND_WORDPRESS = 'both';

	public const NO_COLLECTIONS = 'none';

	public const BY_DEFAULT = array(
		'editor'       => self::COLLECTIONS_ONLY,
		'author'       => self::COLLECTIONS_ONLY,
		'contributor'  => self::COLLECTIONS_ONLY,
		'shop_manager' => self::COLLECTIONS_AND_WORDPRESS,
	);

	public static function by_default( string $role ): string {
		return self::BY_DEFAULT[ $role ] ?? self::NO_COLLECTIONS;
	}
}
