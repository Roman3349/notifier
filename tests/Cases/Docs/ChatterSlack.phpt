<?php declare(strict_types = 1);

/**
 * Slack: configuration and example of .docs/chatter-slack.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Nette\Utils\Json;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\SlackOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				slack:
					scheme: slack
					user: xoxb-your-bot-token # Bot User OAuth Token
					options:
						channel: orders # Channel name or ID
		channelPolicy:
			high: [chat/slack]
			medium: [chat/slack]
	' . Guzzle::SERVICES);

	Guzzle::mock($container)->append(
		static function (RequestInterface $request): Response {
			Assert::same('https://slack.com/api/chat.postMessage', (string) $request->getUri());
			Assert::same('Bearer xoxb-your-bot-token', $request->getHeaderLine('Authorization'));
			$body = Requests::json($request);
			Assert::same('orders', $body['channel']);
			Assert::same('Order 123 has been shipped', $body['text']);
			Assert::contains('Order 123 is on its way.', Json::encode($body['blocks']));

			return new Response(200, [], '{"ok":true,"channel":"C123","ts":"1700000000.000100"}');
		},
		static function (RequestInterface $request): Response {
			Assert::same('https://slack.com/api/chat.postMessage', (string) $request->getUri());
			Assert::same('Bearer xoxb-your-bot-token', $request->getHeaderLine('Authorization'));
			$body = Requests::json($request);
			Assert::same('orders', $body['channel']);
			Assert::same('Order 123 has been shipped', $body['text']);
			Assert::same('section', $body['blocks'][0]['type']);
			Assert::same(['type' => 'mrkdwn', 'text' => '*Order 123* has been shipped :package:'], array_intersect_key($body['blocks'][0]['text'], ['type' => 0, 'text' => 0]));

			return new Response(200, [], '{"ok":true,"channel":"C123","ts":"1700000000.000200"}');
		},
	);

	$notifier = $container->createInstance(SlackOrderNotifier::class);
	assert($notifier instanceof SlackOrderNotifier);
	$notifier->notifyShipped('123');
	$notifier->notifyShippedFormatted('123');

	Guzzle::assertAllSent($container);
});
