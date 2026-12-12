<?php declare(strict_types = 1);

namespace Contributte\Notifier\Http;

use Closure;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * Symfony HTTP client sending requests by a PSR-18 HTTP client, used by the transports of Symfony Notifier bridges
 *
 * Request options (json, query, auth_bearer, ...) are normalized and responses are created by the Symfony mock HTTP client,
 * which calls the PSR-18 client for each request. Responses are buffered, which is fine for notifier transports.
 */
final class Psr18HttpClient implements HttpClientInterface
{

	private MockHttpClient $client;

	public function __construct(
		private readonly ClientInterface $psrClient,
		private readonly RequestFactoryInterface $requestFactory,
		private readonly StreamFactoryInterface $streamFactory,
	)
	{
		$this->client = new MockHttpClient($this->send(...), null);
	}

	/**
	 * @param array<mixed> $options
	 */
	public function request(string $method, string $url, array $options = []): ResponseInterface
	{
		return $this->client->request($method, $url, $options);
	}

	/**
	 * @param ResponseInterface|iterable<array-key, ResponseInterface> $responses
	 */
	public function stream(ResponseInterface|iterable $responses, float|null $timeout = null): ResponseStreamInterface
	{
		return $this->client->stream($responses, $timeout);
	}

	/**
	 * @param array<mixed> $options
	 */
	public function withOptions(array $options): static
	{
		$clone = clone $this;
		$clone->client = $this->client->withOptions($options);

		return $clone;
	}

	/**
	 * Sends the request normalized by the Symfony mock HTTP client
	 *
	 * @param array{normalized_headers?: array<string, list<string>>, body?: string|Closure} $options
	 */
	private function send(string $method, string $url, array $options): MockResponse
	{
		$request = $this->requestFactory->createRequest($method, $url);

		foreach ($options['normalized_headers'] ?? [] as $headers) {
			foreach ($headers as $header) {
				[$name, $value] = explode(':', $header, 2);
				$request = $request->withAddedHeader($name, ltrim($value));
			}
		}

		$body = $this->readBody($options['body'] ?? '');
		if ($body !== '') {
			$request = $request->withBody($this->streamFactory->createStream($body));
		}

		try {
			$response = $this->psrClient->sendRequest($request);
		} catch (ClientExceptionInterface $e) {
			// The transport exception is thrown when the response is accessed, as by other Symfony HTTP clients
			return new MockResponse('', ['error' => $e->getMessage()]);
		}

		$headers = [];
		foreach ($response->getHeaders() as $name => $values) {
			foreach ($values as $value) {
				$headers[] = $name . ': ' . $value;
			}
		}

		return new MockResponse((string) $response->getBody(), [
			'http_code' => $response->getStatusCode(),
			'response_headers' => $headers,
		]);
	}

	private function readBody(string|Closure $body): string
	{
		if (is_string($body)) {
			return $body;
		}

		// Streamed body, the closure returns chunks until an empty string
		$content = '';
		while (($chunk = $body(16372)) !== '') {
			assert(is_string($chunk));
			$content .= $chunk;
		}

		return $content;
	}

}
