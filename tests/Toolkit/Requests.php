<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use Nette\Utils\Json;
use Psr\Http\Message\RequestInterface;

/**
 * Bodies of PSR-7 requests
 */
final class Requests
{

	/**
	 * Returns the JSON body of the request
	 *
	 * @return array<mixed>
	 */
	public static function json(RequestInterface $request): array
	{
		return (array) Json::decode((string) $request->getBody(), forceArrays: true);
	}

	/**
	 * Returns the form body of the request
	 *
	 * @return array<mixed>
	 */
	public static function form(RequestInterface $request): array
	{
		parse_str((string) $request->getBody(), $body);

		return $body;
	}

}
