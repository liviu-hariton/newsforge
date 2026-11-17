<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use RuntimeException;

/** The search engine is resting after repeated failures; the outbox retries later. */
final class SearchEngineUnavailable extends RuntimeException {}
