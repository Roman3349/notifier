<?php declare(strict_types = 1);

namespace Contributte\Notifier\Channel;

use Contributte\Notifier\Mail\MailChannel;
use Contributte\Notifier\Mail\MailMessage;
use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Channel\ChatChannel;
use Symfony\Component\Notifier\Channel\DesktopChannel;
use Symfony\Component\Notifier\Channel\PushChannel;
use Symfony\Component\Notifier\Channel\SmsChannel;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\DesktopMessage;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Component\Notifier\Message\PushMessage;
use Symfony\Component\Notifier\Message\SmsMessage;

/**
 * Transports sending messages of notifier channels
 */
enum ChannelTransports: string
{

	/**
	 * Chatter transports configured by DSNs
	 */
	case Chatter = 'chatter';

	/**
	 * Texter transports configured by DSNs
	 */
	case Texter = 'texter';

	/**
	 * Nette mailer
	 */
	case Mail = 'mail';

	/**
	 * Returns the channels sending messages by the transports
	 *
	 * @return array<string, array{channel: class-string<ChannelInterface>, message: class-string<MessageInterface>}> Channel and message classes indexed by channel names
	 */
	public function getChannels(): array
	{
		return match ($this) {
			self::Chatter => [
				'chat' => ['channel' => ChatChannel::class, 'message' => ChatMessage::class],
			],
			self::Texter => [
				'sms' => ['channel' => SmsChannel::class, 'message' => SmsMessage::class],
				'push' => ['channel' => PushChannel::class, 'message' => PushMessage::class],
				'desktop' => ['channel' => DesktopChannel::class, 'message' => DesktopMessage::class],
			],
			self::Mail => [
				'email' => ['channel' => MailChannel::class, 'message' => MailMessage::class],
			],
		};
	}

}
