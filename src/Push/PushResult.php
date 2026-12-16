<?php

namespace VanDmade\Cuztomisable\Push;

/**
 * How one notification to one phone went.
 */
class PushResult
{

    public function __construct(
        public readonly bool $successful,
        // The provider's id for it, to ask for its receipt with
        public readonly ?string $ticket = null,
        public readonly ?string $error = null,
        // The phone can't be reached any more (the app's gone, or notifications were turned off) - its token's no good
        public readonly bool $unregistered = false
    ) {
    }

}
