<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FeatureFlag extends Model
{
    protected $fillable = ['key', 'enabled', 'rules'];

    protected $casts = ['enabled' => 'boolean', 'rules' => 'array'];

    public static function isEnabled(string $key, ?array $context = null): bool
    {
        $flag = Cache::remember("feature_flag:{$key}", 300, fn () => static::where('key', $key)->first());
        if (! $flag || ! $flag->enabled) {
            return false;
        }
        // rules : ciblage optionnel (roles, platform, min_version…)
        if ($flag->rules && $context) {
            foreach ($flag->rules as $ruleKey => $allowed) {
                if (array_key_exists($ruleKey, $context) && ! in_array($context[$ruleKey], (array) $allowed, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
