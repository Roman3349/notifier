<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class FakePsrClient implements ClientInterface
{

	/** @var list<RequestInterface> */
	public array $requests = [];

	public function __construct(
		private readonly ResponseInterface|null $response = null,
	)
	{
	}

	public function sendRequest(RequestInterface $request): ResponseInterface
	{
		$this->requests[] = $request;

		if ($request->getUri()->getHost() === 'unreachable.example.com') {
			throw new class ('Could not resolve host', $request) extends RuntimeException implements NetworkExceptionInterface {

				public function __construct(
					string $message,
					private readonly RequestInterface $request,
				)
				{
					parent::__construct($message);
				}

				public function getRequest(): RequestInterface
				{
					return $this->request;
				}

			};
		}

		return $this->response ?? new Response(200, ['Content-Type' => 'application/json', 'X-Id' => ['a', 'b']], '{"id":"123"}');
	}

}
