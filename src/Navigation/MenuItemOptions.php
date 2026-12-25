<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;

/**
 * Checks the settings that "add-item" and "set-item" have in common.
 */
final class MenuItemOptions
{
    /**
     * @return array<string, string> only the ones that were given
     */
    public static function given(Arguments $arguments): array
    {
        $values = [];

        $label = $arguments->optionalText('label');
        if ($label !== null) {
            $values['label'] = trim($label);
            if ($values['label'] === '' || mb_strlen($values['label']) > 100) {
                throw new CommandError('The label must be 1 to 100 characters long.');
            }
        }

        $address = $arguments->optionalText('address');
        if ($address !== null) {
            // Two slashes would lead to another site.
            if (mb_strlen($address) > 1000 || preg_match('~^(/(?![/\\\\])|https?://[^/\s])[^\s]*$~Du', $address) !== 1) {
                throw new CommandError('The address starts with /, https:// or http:// and has no spaces.');
            }
            $values['address'] = $address;
        }

        return $values;
    }
}
