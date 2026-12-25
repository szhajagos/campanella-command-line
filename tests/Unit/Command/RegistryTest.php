<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\Command;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\Command\Registry;
use Campanella\Command\Token;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RegistryTest extends TestCase
{
    private Registry $registry;

    protected function setUp(): void
    {
        $this->registry = new Registry();
        $this->registry->add(
            self::command(new Definition('layout.add-column', 'layout {layout} region {region} add-column', '', 'p', [
                new Parameter('layout', ParameterType::Text, ''),
                new Parameter('region', ParameterType::Text, ''),
                new Parameter('width', ParameterType::Integer, ''),
            ])),
            self::command(new Definition('route.create', 'route create {path}', '', 'p', [
                new Parameter('path', ParameterType::Text, ''),
                new Parameter('template', ParameterType::Text, '', required: false),
                new Parameter('active', ParameterType::Boolean, '', required: false),
            ])),
            self::command(new Definition('route.show', 'route {path}', '', 'p', [
                new Parameter('path', ParameterType::Text, ''),
            ])),
        );
    }

    /**
     * @param array<string, string|int|bool> $arguments
     */
    #[DataProvider('validLines')]
    public function testTextForm(string $line, string $name, array $arguments): void
    {
        $invocation = $this->registry->fromText($line);

        self::assertSame($name, $invocation->definition->name);
        self::assertSame($arguments, $invocation->arguments->values);
    }

    /**
     * @return iterable<string, array{string, string, array<string, string|int|bool>}>
     */
    public static function validLines(): iterable
    {
        yield 'parameters between words' => [
            'layout home region main add-column width=4', 'layout.add-column', ['layout' => 'home', 'region' => 'main', 'width' => 4],
        ];
        yield 'braces and slashes' => [
            'route create /news/{slug} template=article', 'route.create', ['path' => '/news/{slug}', 'template' => 'article'],
        ];
        yield 'literal words win' => ['route create path=/a', 'route.create', ['path' => '/a']];
        yield 'boolean' => ['route create /a active=false', 'route.create', ['path' => '/a', 'active' => false]];
        yield 'double quotes' => ['route create /a template="a \"b\" # \\\\ \n é"', 'route.create', ['path' => '/a', 'template' => "a \"b\" # \\ \n é"]];
        yield 'single quotes' => ["route create /a template='a \\n \"b\"'", 'route.create', ['path' => '/a', 'template' => 'a \n "b"']];
        yield 'quoted pair is a value' => ['route create "a=b"', 'route.create', ['path' => 'a=b']];
        yield 'empty value' => ['route create /a template=""', 'route.create', ['path' => '/a', 'template' => '']];
        yield 'comment' => ["  route\tcreate /a#b # comment \"", 'route.create', ['path' => '/a#b']];
    }

    #[DataProvider('invalidLines')]
    public function testInvalidTextIsExplained(string $line, string $message): void
    {
        $this->expectException(CommandError::class);
        $this->expectExceptionMessage($message);
        $this->registry->fromText($line);
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function invalidLines(): iterable
    {
        yield ['', 'No command given'];
        yield ['# only a comment', 'No command given'];
        yield ['nothing here', 'Unknown command: nothing here'];
        yield ['route create /a /b', 'route create <path> [template=<text>]'];
        yield ['route create', 'The argument "path" is missing.'];
        yield ['route create /a path=/b', 'The argument "path" is given twice.'];
        yield ['route create /a template=a template=b', 'The argument "template" is given twice.'];
        yield ['route create /a colour=red', 'Unknown argument "colour".'];
        yield ['route create /a active=maybe', 'The argument "active" must be of type boolean.'];
        yield ['layout home region main add-column width=4.5', 'The argument "width" must be of type integer.'];
        yield ['route create "/a', 'The quote opened at character 14 is not closed.'];
        yield ["route create \xff", 'The argument "path" must be of type text.'];
    }

    public function testJsonFormGivesTheSameResult(): void
    {
        $json = $this->registry->fromJson('{"command":"layout.add-column","args":{"layout":"home","region":"main","width":4}}');
        $text = $this->registry->fromText('layout home region main add-column width=4');

        self::assertSame($text->command, $json->command);
        self::assertEquals($text->arguments, $json->arguments);
    }

    #[DataProvider('invalidJson')]
    public function testInvalidJsonIsRejected(string $json): void
    {
        $this->expectException(CommandError::class);
        $this->registry->fromJson($json);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidJson(): iterable
    {
        yield ['{'];
        yield ['"route.create"'];
        yield ['{"args":{}}'];
        yield ['{"command":"route.create","args":"/a"}'];
        yield ['{"command":"route.create","args":{"path":"/a"},"extra":1}'];
        yield ['{"command":"route.create","args":{"path":["/a"]}}'];
        yield ['{"command":"missing"}'];
    }

    public function testWordsFromTheShellKeepTheirSpaces(): void
    {
        $words = ['route', 'create', '/a', 'template=two words = fine'];
        $invocation = $this->registry->fromTokens(array_map(Token::fromWord(...), $words));

        self::assertSame(['path' => '/a', 'template' => 'two words = fine'], $invocation->arguments->values);
    }

    private static function command(Definition $definition): Command
    {
        return new readonly class ($definition) implements Command {
            public function __construct(private Definition $definition) {}

            public function definition(): Definition
            {
                return $this->definition;
            }

            public function execute(Arguments $arguments, Context $context): Outcome
            {
                return new Outcome('');
            }
        };
    }
}
