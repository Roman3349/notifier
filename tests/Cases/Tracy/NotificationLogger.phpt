<?php declare(strict_types = 1);

use Contributte\Notifier\Tracy\MessageState;
use Contributte\Notifier\Tracy\NotificationLogger;
use Contributte\Tester\Toolkit;
use Symfony\Component\Notifier\Event\FailedMessageEvent;
use Symfony\Component\Notifier\Event\MessageEvent;
use Symfony\Component\Notifier\Event\SentMessageEvent;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SentMessage;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Queued message sent later by the same process
Toolkit::test(static function (): void {
	$logger = new NotificationLogger();
	$message = new ChatMessage('Queued');

	$logger->onMessage(new MessageEvent($message, true));
	Assert::same(MessageState::Queued, $logger->getMessages()[0]->state);

	$logger->onMessage(new MessageEvent($message));
	Assert::count(1, $logger->getMessages());
	Assert::same(MessageState::Sending, $logger->getMessages()[0]->state);

	$logger->onSentMessage(new SentMessageEvent(new SentMessage($message, 'null')));
	Assert::count(1, $logger->getMessages());
	Assert::same(MessageState::Sent, $logger->getMessages()[0]->state);
	Assert::same('null', $logger->getMessages()[0]->transport);
	Assert::null($logger->getMessages()[0]->messageId);

	$logger->reset();
	Assert::same([], $logger->getMessages());
});

// Sent and failed messages without the preceding message event
Toolkit::test(static function (): void {
	$logger = new NotificationLogger();
	$error = new RuntimeException('Failure');

	$logger->onSentMessage(new SentMessageEvent(new SentMessage(new ChatMessage('Sent'), 'null')));
	$logger->onFailedMessage(new FailedMessageEvent(new ChatMessage('Failed'), $error));

	$messages = $logger->getMessages();
	Assert::count(2, $messages);
	Assert::same(MessageState::Sent, $messages[0]->state);
	Assert::same(MessageState::Failed, $messages[1]->state);
	Assert::same($error, $messages[1]->error);
});

// Secrets of transports are hidden, the configured transport name is preferred
Toolkit::test(static function (): void {
	Assert::same('null', NotificationLogger::hideSecrets('null'));
	Assert::same('slack://hooks.slack.com', NotificationLogger::hideSecrets('slack://hooks.slack.com?channel=general'));
	Assert::same('microsoftteams://outlook.office.com', NotificationLogger::hideSecrets('microsoftteams://outlook.office.com/webhookb2/secret@tenant/IncomingWebhook/id'));
	Assert::same('telegram://api.telegram.org || ntfy://ntfy.sh:8080', NotificationLogger::hideSecrets('telegram://bot:token@api.telegram.org/x || ntfy://ntfy.sh:8080/topic?x=1'));

	$logger = new NotificationLogger();
	$logger->onSentMessage(new SentMessageEvent(new SentMessage(new ChatMessage('Without name'), 'microsoftteams://outlook.office.com/webhookb2/secret')));
	$logger->onSentMessage(new SentMessageEvent(new SentMessage((new ChatMessage('With name'))->transport('teams'), 'microsoftteams://outlook.office.com/webhookb2/secret')));
	Assert::same(['microsoftteams://outlook.office.com', 'teams'], array_map(static fn ($logged): ?string => $logged->transport, $logger->getMessages()));
});

// State colors
Toolkit::test(static function (): void {
	Assert::same(
		['#2a6496', '#8a6d3b', '#3c763d', '#cd1818'],
		array_map(static fn (MessageState $state): string => $state->getColor(), MessageState::cases()),
	);
});
