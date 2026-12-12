<?php declare(strict_types = 1);

/**
 * Microsoft Teams: configuration and example of .docs/chatter-microsoft-teams.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\TeamsOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				teams:
					scheme: microsoftteams
					host: default123.45.environment.api.powerplatform.com
					path: /powerautomate/automations/direct/workflows/678/triggers/manual/paths/invoke
					options:
						api-version: "1"
						sp: /triggers/manual/run
						sv: "1.0"
						sig: your-signature
		channelPolicy:
			high: [chat/teams]
	' . Guzzle::SERVICES);

	$url = 'https://default123.45.environment.api.powerplatform.com/powerautomate/automations/direct/workflows/678/triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=your-signature';
	Guzzle::mock($container)->append(
		static function (RequestInterface $request) use ($url): Response {
			Assert::same($url, (string) $request->getUri());
			Assert::same('Order 123 has been shipped', Requests::json($request)['text']);

			// Workflows respond with HTTP 202
			return new Response(202, ['request-id' => 'request-1']);
		},
		static function (RequestInterface $request) use ($url): Response {
			Assert::same($url, (string) $request->getUri());
			$body = Requests::json($request);
			Assert::same('Order 123', $body['title']);
			Assert::same('The order has been shipped.', $body['text']);
			Assert::same('#2ECC71', $body['themeColor']);

			return new Response(202, ['request-id' => 'request-2']);
		},
	);

	$notifier = $container->createInstance(TeamsOrderNotifier::class);
	assert($notifier instanceof TeamsOrderNotifier);
	$notifier->notifyShipped('123');
	$notifier->notifyShippedFormatted('123');

	Guzzle::assertAllSent($container);
});
