<?php declare(strict_types = 1);

/**
 * Telegram: configuration and example of .docs/chatter-telegram.md (copied to Tests\Fixtures\Docs)
 */

use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tester\Assert;
use Tests\Fixtures\Docs\TelegramOrderNotifier;
use Tests\Toolkit\Containers;
use Tests\Toolkit\Guzzle;
use Tests\Toolkit\Requests;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(static function (): void {
	$container = Containers::create('
	notifier:
		chatter:
			transports:
				telegram:
					scheme: telegram
					user: "123456789" # Bot ID, the part of the token before the colon
					password: your-bot-secret # The part of the token after the colon
					options:
						channel: "-1001234567890" # Chat ID
		channelPolicy:
			high: [chat/telegram]
	' . Guzzle::SERVICES);

	Guzzle::mock($container)->append(
		static function (RequestInterface $request): Response {
			Assert::same('https://api.telegram.org/bot123456789:your-bot-secret/sendMessage', (string) $request->getUri());
			Assert::equal(['chat_id' => '-1001234567890', 'parse_mode' => 'MarkdownV2', 'text' => 'Order 123 has been shipped'], Requests::json($request));

			return new Response(200, [], '{"ok":true,"result":{"message_id":1}}');
		},
		static function (RequestInterface $request): Response {
			Assert::same('https://api.telegram.org/bot123456789:your-bot-secret/sendMessage', (string) $request->getUri());
			Assert::equal([
				'parse_mode' => 'HTML',
				'disable_web_page_preview' => true,
				'chat_id' => '-1001234567890',
				'text' => '<b>Order 123</b> has been shipped',
			], Requests::json($request));

			return new Response(200, [], '{"ok":true,"result":{"message_id":2}}');
		},
	);

	$notifier = $container->createInstance(TelegramOrderNotifier::class);
	assert($notifier instanceof TelegramOrderNotifier);
	$notifier->notifyShipped('123');
	$notifier->notifyShippedFormatted('123');

	Guzzle::assertAllSent($container);
});
