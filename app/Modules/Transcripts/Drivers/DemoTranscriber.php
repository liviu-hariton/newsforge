<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Drivers;

use App\Modules\Transcripts\Contracts\Transcriber;
use App\Modules\Transcripts\Data\TranscriptResult;

/** For the demo and for trying the page out: a fixed two-voice interview, whatever the audio says. */
final readonly class DemoTranscriber implements Transcriber
{
    public const string KEY = 'demo';

    public function transcribe(string $path, string $mime, ?string $language, bool $speakers): TranscriptResult
    {
        $lines = $language === 'en'
            ? [['A', 'How high did the water rise overnight?'], ['B', 'About forty centimetres. We have not seen that since 2010.'], ['A', 'And the dyke?'], ['B', 'It gave way over thirty metres, near the old pumping station.']]
            : [['A', 'Cât a crescut apa peste noapte?'], ['B', 'Cam patruzeci de centimetri. Din 2010 n-am mai văzut așa ceva.'], ['A', 'Și digul?'], ['B', 'A cedat pe vreo treizeci de metri, lângă vechea stație de pompare.']];
        $segments = [];

        foreach ($lines as $i => [$speaker, $text]) {
            $segments[] = ['start' => $i * 6.0, 'end' => $i * 6.0 + 5.5, 'speaker' => $speakers ? $speaker : '', 'text' => $text];
        }

        return new TranscriptResult(implode("\n", array_column($segments, 'text')), $segments, 'demo');
    }
}
