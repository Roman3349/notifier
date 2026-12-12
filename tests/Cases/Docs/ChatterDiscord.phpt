<?php declare(strict_types = 1);

/**
 * Discord: configuration and example of .docs/chatter-discord.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\DiscordOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				discord:
					scheme: discord
					user: your-webhook-token # The last part of the webhook URL
					options:
						webhook_id: "1234567890" # The part of the webhook URL before the token
		channelPolicy:
			high: [chat/discord]
	' . Guzzle::SERVICES);

	Guzzle::mock($container)->append(
		static function (RequestInterface $request): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same('https://discord.com/api/webhooks/1234567890/your-webhook-token', (string) $request->getUri());
			Assert::same(['content' => 'Order 123 has been shipped'], Requests::json($request));

			return new Response(204);
		},
		static function (RequestInterface $request): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same('https://discord.com/api/webhooks/1234567890/your-webhook-token', (string) $request->getUri());
			Assert::equal([
				'embeds' => [['title' => 'Order 123', 'description' => 'The order has been shipped.', 'color' => 0x2ECC71]],
				'content' => 'Order 123 has been shipped',
			], Requests::json($request));

			return new Response(204);
		},
	);

	$notifier = $container->createInstance(DiscordOrderNotifier::class);
	assert($notifier instanceof DiscordOrderNotifier);
	$notifier->notifyShipped('123');
	$notifier->notifyShippedFormatted('123');

	Guzzle::assertAllSent($container);
});
