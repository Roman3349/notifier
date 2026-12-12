<?php declare(strict_types = 1);

namespace Contributte\Notifier\Http;

use Contributte\Notifier\Exception\LogicalException;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Creates the HTTP client of notifier transports
 */
final class HttpClientFactory
{

	/**
	 * @param ClientInterface|HttpClientInterface $client PSR-18 or Symfony HTTP client
	 * @param RequestFactoryInterface|null $requestFactory PSR-17 request factory, required by a PSR-18 client
	 * @param StreamFactoryInterface|null $streamFactory PSR-17 stream factory, required by a PSR-18 client
	 */
	public static function create(
		ClientInterface|HttpClientInterface $client,
		RequestFactoryInterface|null $requestFactory = null,
		StreamFactoryInterface|null $streamFactory = null,
	): HttpClientInterface
	{
		if ($client instanceof HttpClientInterface) {
			return $client;
		}

		// PSR-17 factory of Guzzle (e.g. registered by contributte/guzzlette) is used by default
		if (($requestFactory === null || $streamFactory === null) && class_exists(HttpFactory::class)) {
			$factory = new HttpFactory();
			$requestFactory ??= $factory;
			$streamFactory ??= $factory;
		}

		if ($requestFactory === null || $streamFactory === null) {
			throw new LogicalException('PSR-18 HTTP client of the notifier requires PSR-17 request and stream factories, configure "notifier.httpFactory" or register them as services.');
		}

		return new Psr18HttpClient($client, $requestFactory, $streamFactory);
	}

}
