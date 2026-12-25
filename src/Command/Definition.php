<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Describes a command. Parsing, validation and the help are all based on this.
 */
final readonly class Definition
{
    /** @var array<string, Parameter> */
    public array $parameters;

    /** @var list<string> */
    public array $pattern;

    /**
     * @param string          $name       the name in the JSON form, such as "config.set"
     * @param string          $pattern    the text form; words in braces are parameters, such as "config set {name} {value}"
     * @param string          $permission what the user needs to run it
     * @param list<Parameter> $parameters
     * @param bool            $readOnly   read-only commands are not logged and must not change anything
     */
    public function __construct(
        public string $name,
        string $pattern,
        public string $description,
        public string $permission,
        array $parameters = [],
        public bool $readOnly = false,
    ) {
        $this->parameters = array_column($parameters, null, 'name');
        $this->pattern = explode(' ', $pattern);

        foreach ($this->pattern as $word) {
            $parameter = self::placeholder($word);
            if ($parameter !== null && !isset($this->parameters[$parameter])) {
                throw new \LogicException(\sprintf('The pattern of "%s" uses the undefined parameter "%s".', $name, $parameter));
            }
        }
    }

    /**
     * The parameter a pattern word stands for, or null for a literal word.
     */
    public static function placeholder(string $word): ?string
    {
        return preg_match('/^\{([a-z][a-z0-9-]*)\}$/', $word, $match) === 1 ? $match[1] : null;
    }

    public function usage(): string
    {
        $words = [];
        $positional = [];
        foreach ($this->pattern as $word) {
            $name = self::placeholder($word);
            if ($name === null) {
                $words[] = $word;
                continue;
            }
            $positional[] = $name;
            $words[] = $this->parameters[$name]->required ? "<$name>" : "[<$name>]";
        }
        foreach ($this->parameters as $parameter) {
            if (!\in_array($parameter->name, $positional, true)) {
                $usage = $parameter->name . '=<' . $parameter->type->value . '>';
                $words[] = $parameter->required ? $usage : "[$usage]";
            }
        }

        return implode(' ', $words);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @throws CommandError listing every problem at once
     */
    public function validate(array $values): Arguments
    {
        $problems = [];
        $valid = [];

        foreach ($values as $name => $value) {
            $parameter = $this->parameters[$name] ?? null;
            if ($parameter === null) {
                $problems[] = \sprintf('Unknown argument "%s".', $name);
                continue;
            }
            $converted = $parameter->type->convert($value);
            if ($converted === null) {
                $problems[] = $parameter->type === ParameterType::Name
                    ? \sprintf('The argument "%s" must be a name: lowercase letters, digits and hyphens, starting with a letter.', $name)
                    : \sprintf('The argument "%s" must be of type %s.', $name, $parameter->type->value);
                continue;
            }
            $valid[$name] = $converted;
        }
        foreach ($this->parameters as $parameter) {
            if ($parameter->required && !\array_key_exists($parameter->name, $values)) {
                $problems[] = \sprintf('The argument "%s" is missing.', $parameter->name);
            }
        }

        if ($problems !== []) {
            throw new CommandError(implode("\n", [...$problems, 'Usage: ' . $this->usage()]));
        }

        return new Arguments($valid);
    }
}
