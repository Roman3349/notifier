<?php declare(strict_types = 1);

use Contributte\Notifier\Tracy\NotificationLogger;
use Contributte\Notifier\Tracy\NotifierPanel;
use Contributte\Tester\Toolkit;
use Symfony\Component\Notifier\Event\FailedMessageEvent;
use Symfony\Component\Notifier\Event\MessageEvent;
use Symfony\Component\Notifier\Event\SentMessageEvent;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SentMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Without messages and transports
Toolkit::test(static function (): void {
	$panel = new NotifierPanel(new NotificationLogger());

	Assert::matchFile(__DIR__ . '/expected/tab.empty.html', $panel->getTab());
	Assert::matchFile(__DIR__ . '/expected/panel.empty.html', $panel->getPanel());
});

// Queued, sent and failed messages
Toolkit::test(static function (): void {
	$logger = new NotificationLogger();

	$queued = new ChatMessage('Queued <message>');
	$logger->onMessage(new MessageEvent($queued, true));

	$sent = (new ChatMessage('Sent message'))->transport('slack');
	$logger->onMessage(new MessageEvent($sent));
	$sentMessage = new SentMessage($sent, 'slack://hooks.slack.com?channel=general');
	$sentMessage->setMessageId('1234.5678');
	$logger->onSentMessage(new SentMessageEvent($sentMessage));

	$failed = new SmsMessage('+420123456789', 'Failed message');
	$logger->onMessage(new MessageEvent($failed));
	$logger->onFailedMessage(new FailedMessageEvent($failed, new RuntimeException('Invalid "token"')));

	$panel = new NotifierPanel($logger, [
		'chatter' => ['slack', 'teams'],
		'texter' => ['sms'],
	]);

	Assert::matchFile(__DIR__ . '/expected/tab.messages.html', $panel->getTab());
	Assert::matchFile(__DIR__ . '/expected/panel.messages.html', $panel->getPanel());
});
