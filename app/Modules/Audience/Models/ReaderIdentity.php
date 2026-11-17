<?php

declare(strict_types=1);

namespace App\Modules\Audience\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A reader's account with Google, Facebook or X, used to sign in.
 *
 * @property int $id
 * @property int $reader_id
 * @property string $provider
 * @property string $provider_id
 */
#[Fillable(['reader_id', 'provider', 'provider_id'])]
final class ReaderIdentity extends Model {}
