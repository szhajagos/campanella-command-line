<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Reads batch scripts: one command per line, with comments and variables.
 */
final class Script
{
    /**
     * @return list<ScriptStep>
     *
     * @throws CommandError listing the mistakes of every line at once
     */
    public static function parse(string $text, Registry $registry): array
    {
        // Editors on Windows add these.
        $text = str_replace("\r\n", "\n", preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text);

        $steps = $problems = $variables = [];
        $offset = 0;
        while ($offset < \strlen($text)) {
            $start = $offset;
            $line = substr_count($text, "\n", 0, $start) + 1;
            try {
                if (preg_match('/\G[ \t]*set[ \t]+\$([a-z][a-z0-9_]*)[ \t]*=/', $text, $match, 0, $offset) === 1) {
                    $offset += \strlen($match[0]);
                    $tokens = Tokenizer::tokenizeCommand($text, $offset, $variables);
                    if (\count($tokens) !== 1 || $tokens[0]->name !== null) {
                        throw new CommandError(\sprintf('A variable takes one value: set $%s = value. Use quotes if it has spaces or an equals sign.', $match[1]));
                    }
                    $variables[$match[1]] = $tokens[0]->value;
                    continue;
                }

                $tokens = Tokenizer::tokenizeCommand($text, $offset, $variables);
                if ($tokens === []) {
                    continue;
                }
                $invocation = $registry->fromTokens($tokens);
                if ($invocation->command instanceof UndoCommand || $invocation->command instanceof RedoCommand) {
                    throw new CommandError('A script cannot contain undo or redo.');
                }
                $steps[] = new ScriptStep($line, $invocation);
            } catch (CommandError $error) {
                $problems[] = \sprintf('Line %d: %s', $line, $error->getMessage());
                if ($offset <= $start || $text[$offset - 1] !== "\n") {
                    $offset += strcspn($text, "\n", $offset) + 1;
                }
            }
        }

        if ($problems !== []) {
            throw new CommandError(implode("\n", $problems));
        }

        return $steps !== [] ? $steps : throw new CommandError('The script contains no commands.');
    }
}
