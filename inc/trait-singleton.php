<?php
/**
 * Implements the singleton pattern.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Implements the singleton pattern.
 */
trait Singleton {
	/**
	 * An array of class singletons.
	 *
	 * @var static[]
	 */
	private static array $instances = [];

	/**
	 * Gets a new or existing class instance.
	 *
	 * @return static The class singleton.
	 */
	public static function instance(): static {
		return static::$instances[ static::class ] ??= new static();
	}

	/**
	 * Protect constructor.
	 */
	protected function __construct() {}
}
