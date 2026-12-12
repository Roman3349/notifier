<?php declare(strict_types = 1);

namespace Contributte\Notifier\Tracy;

/**
 * State of a message collected by the notification logger
 */
enum MessageState: string
{

	/**
	 * Message has been dispatched to the Messenger bus
	 */
	case Queued = 'queued';

	/**
	 * Message is being sent by a transport
	 */
	case Sending = 'sending';

	/**
	 * Message has been sent
	 */
	case Sent = 'sent';

	/**
	 * Sending of the message has failed
	 */
	case Failed = 'failed';

	/**
	 * Returns the color of the state in the Tracy panel
	 */
	public function getColor(): string
	{
		return match ($this) {
			self::Queued => '#2a6496',
			self::Sending => '#8a6d3b',
			self::Sent => '#3c763d',
			self::Failed => '#cd1818',
		};
	}

}
