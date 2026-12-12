<?php declare(strict_types = 1);

namespace Tests\Toolkit;

/**
 * Hides classes of optional packages from the autoloader, to test the behaviour without them
 *
 * Must be called before any class of the hidden namespaces is loaded (each test file runs in its own process).
 */
final class ClassHider
{

	/**
	 * @param list<string> $namespaces Namespace prefixes to hide
	 */
	public static function hide(array $namespaces): void
	{
		$loaders = spl_autoload_functions();
		foreach ($loaders as $loader) {
			spl_autoload_unregister($loader);
		}

		spl_autoload_register(static function (string $class) use ($namespaces, $loaders): void {
			foreach ($namespaces as $namespace) {
				if (str_starts_with($class, $namespace)) {
					return;
				}
			}

			foreach ($loaders as $loader) {
				$loader($class);
				if (class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false) || enum_exists($class, false)) {
					return;
				}
			}
		});
	}

}
