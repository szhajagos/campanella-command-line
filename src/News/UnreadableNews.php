<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * What a source sent cannot be used. The message is shown to the editors.
 */
final class UnreadableNews extends \RuntimeException {}
