<?php declare(strict_types = 1);

use Contributte\Notifier\Exception\LogicalException;
use Contributte\Notifier\Http\HttpClientFactory;
use Contributte\Tester\Toolkit;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tester\Assert;
use Tests\Toolkit\ClassHider;

require_once __DIR__ . '/../../bootstrap.php';

ClassHider::hide(['GuzzleHttp\\']);

// PSR-17 factories are required without Guzzle
Toolkit::test(static function (): void {
	$client = new class implements ClientInterface {

		public function sendRequest(RequestInterface $request): ResponseInterface
		{
			throw new LogicException('Not implemented.');
		}

	};

	Assert::exception(
		static fn () => HttpClientFactory::create($client),
		LogicalException::class,
		'PSR-18 HTTP client of the notifier requires PSR-17 request and stream factories, configure "notifier.httpFactory" or register them as services.',
	);
});
