<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use GuzzleHttp\Handler\MockHandler;
use Nette\DI\Container;
use Tester\Assert;

/**
 * Guzzle client with the mock handler, used as the PSR-18 HTTP client of the notifier
 */
final class Guzzle
{

	/**
	 * Services of the Guzzle client with the mock handler
	 */
	public const SERVICES = '
	services:
		guzzle.mock: GuzzleHttp\Handler\MockHandler
		guzzle.client: GuzzleHttp\Client([handler: GuzzleHttp\HandlerStack::create(@guzzle.mock)])
	';

	/**
	 * Returns the mock handler of the container
	 */
	public static function mock(Container $container): MockHandler
	{
		return $container->getByType(MockHandler::class);
	}

	/**
	 * Asserts that all queued responses of the mock handler have been sent
	 */
	public static function assertAllSent(Container $container): void
	{
		Assert::same(0, self::mock($container)->count(), 'Queued responses of the Guzzle mock handler');
	}

}
