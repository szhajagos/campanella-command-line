<?php

declare(strict_types=1);

namespace Campanella\Layout;

enum BlockType: string
{
    /** Plain text; an empty line starts a new paragraph. */
    case Text = 'text';

    /** HTML; unsafe parts such as scripts are removed when it is shown. */
    case Html = 'html';

    /** A list of articles, chosen with show and limit. */
    case List = 'list';

    /** A menu, chosen by its name. */
    case Menu = 'menu';

    /** A chart, chosen by its name. */
    case Chart = 'chart';

    /** The place of what the address itself shows, see "route bind". */
    case Content = 'content';
}
