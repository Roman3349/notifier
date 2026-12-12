<?php declare(strict_types = 1);

/**
 * Mattermost: configuration and example of .docs/chatter-mattermost.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\MattermostOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				mattermost:
					scheme: mattermost
					host: mattermost.example.com
					user: your-bot-access-token
					options:
						channel: your-channel-id # Channel ID
		channelPolicy:
			high: [chat/mattermost]
	' . Guzzle::SERVICES);

	Guzzle::mock($container)->append(
		static function (RequestInterface $request): Response {
			Assert::same('https://mattermost.example.com/api/v4/posts', (string) $request->getUri());
			Assert::same('Bearer your-bot-access-token', $request->getHeaderLine('Authorization'));
			Assert::equal(['message' => 'Order 123 has been shipped', 'channel_id' => 'your-channel-id'], Requests::json($request));

			return new Response(201, [], '{"id":"post-1"}');
		},
		static function (RequestInterface $request): Response {
			Assert::same('https://mattermost.example.com/api/v4/posts', (string) $request->getUri());
			Assert::same('Bearer your-bot-access-token', $request->getHeaderLine('Authorization'));
			Assert::equal(['channel_id' => 'other-channel-id', 'message' => 'Order **123** has been shipped'], Requests::json($request));

			return new Response(201, [], '{"id":"post-2"}');
		},
	);

	$notifier = $container->createInstance(MattermostOrderNotifier::class);
	assert($notifier instanceof MattermostOrderNotifier);
	$notifier->notifyShipped('123');
	$notifier->notifyShippedTo('123', 'other-channel-id');

	Guzzle::assertAllSent($container);
});
