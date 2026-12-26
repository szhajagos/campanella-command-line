<?php

declare(strict_types=1);

namespace Campanella\News;

use ZBateson\MailMimeParser\Header\AddressHeader;
use ZBateson\MailMimeParser\Header\HeaderConsts;
use ZBateson\MailMimeParser\Message;

/**
 * Reads one letter as a news item.
 */
final class MailReader
{
    /**
     * @param string $sender the address, or the domain with an @, that the letter must come from
     *
     * @throws UnreadableNews
     */
    public static function read(string $letter, string $sender): Incoming
    {
        $message = Message::from($letter, true);
        $from = $message->getHeader(HeaderConsts::FROM);
        $address = strtolower($from instanceof AddressHeader ? $from->getEmail() ?? '' : '');
        if (!(str_starts_with($sender, '@') ? str_ends_with($address, $sender) : $address === $sender)) {
            throw new UnreadableNews(\sprintf('A letter from "%s" was refused, because the source accepts only %s.', $address, $sender));
        }

        $html = $message->getHtmlContent();
        $text = $html ?? htmlspecialchars($message->getTextContent() ?? '', \ENT_NOQUOTES);
        $incoming = new Incoming(
            (string) $message->getHeaderValue(HeaderConsts::MESSAGE_ID),
            htmlspecialchars((string) $message->getHeaderValue(HeaderConsts::SUBJECT), \ENT_NOQUOTES),
            $html === null ? nl2br($text) : $text,
            time: (string) $message->getHeaderValue(HeaderConsts::DATE),
        );

        return $incoming->title !== '' ? $incoming : throw new UnreadableNews('An empty letter arrived.');
    }
}
