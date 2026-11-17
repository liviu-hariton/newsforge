<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $poll_id
 * @property string $label
 * @property int $position
 * @property int $votes
 */
#[Fillable(['poll_id', 'label', 'position', 'votes'])]
#[WithoutTimestamps]
final class PollOption extends Model {}
