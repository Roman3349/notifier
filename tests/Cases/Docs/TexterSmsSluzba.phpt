<?php declare(strict_types = 1);

/**
 * SMS služba: configuration and example of .docs/texter-sms-sluzba.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\SmsOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		texter:
			transports:
				smsSluzba:
					scheme: sms-sluzba
					user: your-login
					password: your-password
		channelPolicy:
			urgent: [sms/smsSluzba]
	' . Guzzle::SERVICES);

	$url = 'https://smsgateapi.sms-sluzba.cz/apixml30/receiver?login=your-login&password=your-password';
	$response = '<?xml version="1.0" encoding="utf-8"?><status><message><id>123</id></message></status>';
	Guzzle::mock($container)->append(
		static function (RequestInterface $request) use ($url, $response): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same($url, (string) $request->getUri());
			Assert::equal(
				['outgoing_message' => ['dr_request' => '20', 'recipient' => '+420123456789', 'text' => 'Order 123 has been shipped']],
				Requests::form($request),
			);

			return new Response(200, [], $response);
		},
		static function (RequestInterface $request) use ($url, $response): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same($url, (string) $request->getUri());
			Assert::equal(
				['outgoing_message' => ['dr_request' => '20', 'recipient' => '+420123456789', 'text' => 'Order 123 will be delivered today', 'send_at' => '20300102090000']],
				Requests::form($request),
			);

			return new Response(200, [], $response);
		},
	);

	$notifier = $container->createInstance(SmsOrderNotifier::class);
	assert($notifier instanceof SmsOrderNotifier);
	$notifier->notifyShipped('123', '+420123456789');
	$notifier->notifyDelivery('123', '+420123456789', new DateTime('2030-01-02 08:00:00', new DateTimeZone('UTC')));

	Guzzle::assertAllSent($container);
});
