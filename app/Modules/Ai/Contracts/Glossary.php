<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

/** The newsroom's glossary for AI translations, as written on Settings → AI (one entry a line). */
interface Glossary
{
    public function text(): string;
}
