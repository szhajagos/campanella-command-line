<?php

declare(strict_types=1);

namespace Campanella\Layout;

enum BlockType: string
{
    /** Plain text; an empty line starts a new paragraph. */
    case Text = 'text';

    /** HTML; unsafe parts such as scripts are removed when it is shown. */
    case Html = 'html';
}
