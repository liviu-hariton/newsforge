{{-- Date · length · season and number, for an episode card or page. --}}
@php
    $parts = [];
    $parts[] = '<time datetime="'.e($episode->published_at?->toAtomString()).'">'.e($episode->published_at?->timezone(config('app.timezone'))->translatedFormat('j F Y')).'</time>';
    if ($episode->duration()) { $parts[] = e($episode->duration()); }
    if ($episode->episode_type !== 'full') { $parts[] = e(__('podcasts.public.'.$episode->episode_type)); }
    elseif ($episode->season && $episode->number) { $parts[] = e(__('podcasts.public.season_episode', ['season' => $episode->season, 'number' => $episode->number])); }
    elseif ($episode->number) { $parts[] = e(__('podcasts.public.episode_n', ['number' => $episode->number])); }
@endphp
<p class="nf-card__meta nf-episode__meta">{!! implode(' · ', $parts) !!}</p>
