<?php

namespace App\Enums;

enum CommandState: string
{
    /** Waiting for the module's next sync. */
    case Queued = 'queued';

    /** Handed to the module; waiting for its result. */
    case Delivered = 'delivered';

    /** Finished: a result arrived, or the command expired unsent. */
    case Done = 'done';
}
