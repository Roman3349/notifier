<?php declare(strict_types = 1);

use Contributte\Notifier\Http\HttpClientFactory;
use Contributte\Notifier\Http\Psr18HttpClient;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\HttpClient\Exception\ClientException;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Tester\Assert;
use Tests\Fixtures\FakePsrClient;

require_once __DIR__ . '/../../bootstrap.php';

// JSON request with a bearer token and a query
Toolkit::test(static function (): void {
	$psrClient = new FakePsrClient();
	$factory = new HttpFactory();
	$client = new Psr18HttpClient($psrClient, $factory, $factory);

	$response = $client->request('POST', 'https://api.example.com/messages', [
		'auth_bearer' => 'secret-token',
		'query' => ['channel' => '#general'],
		'json' => ['text' => 'Hello'],
		'headers' => ['X-Custom' => 'value'],
	]);

	Assert::same(200, $response->getStatusCode());
	Assert::same(['id' => '123'], $response->toArray());
	Assert::same(['a', 'b'], $response->getHeaders()['x-id']);

	Assert::count(1, $psrClient->requests);
	$request = $psrClient->requests[0];
	Assert::same('POST', $request->getMethod());
	Assert::same('https://api.example.com/messages?channel=%23general', (string) $request->getUri());
	Assert::same('Bearer secret-token', $request->getHeaderLine('Authorization'));
	Assert::same('application/json', $request->getHeaderLine('Content-Type'));
	Assert::same('value', $request->getHeaderLine('X-Custom'));
	Assert::same('{"text":"Hello"}', (string) $request->getBody());
});

// Form body, streamed body, request without body
Toolkit::test(static function (): void {
	$psrClient = new FakePsrClient();
	$factory = new HttpFactory();
	$client = new Psr18HttpClient($psrClient, $factory, $factory);

	$client->request('POST', 'https://api.example.com/form', ['body' => ['a' => '1', 'b' => '2']])->getStatusCode();
	$chunks = new SplQueue();
	foreach (['Hello', ' ', 'world'] as $chunk) {
		$chunks->enqueue($chunk);
	}

	$body = static fn (): string => $chunks->isEmpty() ? '' : $chunks->dequeue();
	$client->request('POST', 'https://api.example.com/stream', ['body' => $body])->getStatusCode();
	$client->request('GET', 'https://api.example.com/get')->getStatusCode();

	Assert::same('a=1&b=2', (string) $psrClient->requests[0]->getBody());
	Assert::same('application/x-www-form-urlencoded', $psrClient->requests[0]->getHeaderLine('Content-Type'));
	Assert::same('Hello world', (string) $psrClient->requests[1]->getBody());
	Assert::same('', (string) $psrClient->requests[2]->getBody());
});

// Error responses and transport errors
Toolkit::test(static function (): void {
	$factory = new HttpFactory();
	$client = new Psr18HttpClient(new FakePsrClient(new Response(400, ['Content-Type' => 'application/json'], '{"error":"Invalid token"}')), $factory, $factory);

	$response = $client->request('POST', 'https://api.example.com/messages');
	Assert::same(400, $response->getStatusCode());
	Assert::same('{"error":"Invalid token"}', $response->getContent(false));
	Assert::exception(static fn () => $response->getContent(), ClientException::class, '%a%400%a%');

	$response = $client->request('POST', 'https://unreachable.example.com/messages');
	Assert::exception(static fn () => $response->getStatusCode(), TransportException::class, 'Could not resolve host');
});

// Options and streaming
Toolkit::test(static function (): void {
	$psrClient = new FakePsrClient();
	$factory = new HttpFactory();
	$client = (new Psr18HttpClient($psrClient, $factory, $factory))->withOptions(['base_uri' => 'https://api.example.com/v1/']);

	$response = $client->request('GET', 'messages');
	$content = '';
	foreach ($client->stream($response) as $chunk) {
		$content .= $chunk->getContent();
	}

	Assert::same('{"id":"123"}', $content);
	Assert::same('https://api.example.com/v1/messages', (string) $psrClient->requests[0]->getUri());
});

// Factory
Toolkit::test(static function (): void {
	$symfonyClient = new MockHttpClient();
	Assert::same($symfonyClient, HttpClientFactory::create($symfonyClient));
	Assert::type(Psr18HttpClient::class, HttpClientFactory::create(new FakePsrClient()));

	$factory = new HttpFactory();
	Assert::type(Psr18HttpClient::class, HttpClientFactory::create(new FakePsrClient(), $factory, $factory));
});
