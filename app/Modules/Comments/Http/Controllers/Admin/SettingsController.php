<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers\Admin;

use App\Modules\Comments\Settings\CommentSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Comments → Settings: who comments, pre-moderation, words, repeat offenders, the edit window. */
final class SettingsController
{
    public function edit(CommentSettings $settings): View
    {
        return view('comments.admin.settings', ['settings' => $settings]);
    }

    public function update(Request $request, CommentSettings $settings): RedirectResponse
    {
        $request->validate([
            'who' => ['required', Rule::in(['readers', 'members'])],
            'premoderation' => ['required', Rule::in(['all', 'new_readers', 'none'])],
            'new_reader_comments' => ['required', 'integer', 'between:0,50'],
            'banned_words' => ['nullable', 'string', 'max:20000'],
            'suspect_words' => ['nullable', 'string', 'max:20000'],
            'offender_rate' => ['required', 'integer', 'between:0,100'],
            'offender_minimum' => ['required', 'integer', 'between:1,100'],
            'edit_minutes' => ['required', 'integer', 'between:0,1440'],
            'max_length' => ['required', 'integer', 'between:200,10000'],
            'notice' => ['nullable', 'string', 'max:300'],
        ]);
        $settings->enabled = $request->boolean('enabled');

        foreach (['who', 'premoderation', 'banned_words', 'suspect_words'] as $key) {
            $settings->{$key} = $request->string($key)->value();
        }

        foreach (['new_reader_comments', 'offender_rate', 'offender_minimum', 'edit_minutes', 'max_length'] as $key) {
            $settings->{$key} = $request->integer($key);
        }

        $settings->notice = $request->filled('notice') ? $request->string('notice')->value() : null;
        $settings->save();

        return back()->with('status', __('comments.admin.settings_saved'));
    }
}
