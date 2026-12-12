<?php declare(strict_types = 1);

namespace Contributte\Notifier\Transport;

use SensitiveParameter;

/**
 * Formats a notifier DSN string from its parts, so that the user, password and options do not have to be URL encoded in the configuration
 */
final class DsnFormatter
{

	/**
	 * @param array<string, mixed> $options Query options, e.g. the chat channel
	 */
	public static function format(
		string $scheme,
		string $host = 'default',
		#[SensitiveParameter] string|null $user = null,
		#[SensitiveParameter] string|null $password = null,
		int|null $port = null,
		string|null $path = null,
		array $options = [],
	): string
	{
		$auth = '';
		if ($user !== null && $user !== '') {
			$auth = rawurlencode($user);
		}

		if ($password !== null && $password !== '') {
			$auth .= ':' . rawurlencode($password);
		}

		$dsn = $scheme . '://' . ($auth !== '' ? $auth . '@' : '') . $host;

		if ($port !== null) {
			$dsn .= ':' . $port;
		}

		if ($path !== null && $path !== '') {
			$dsn .= '/' . ltrim($path, '/');
		}

		$options = array_filter($options, static fn (mixed $value): bool => $value !== null);
		if ($options !== []) {
			$dsn .= '?' . http_build_query($options, '', '&', PHP_QUERY_RFC3986);
		}

		return $dsn;
	}

}
