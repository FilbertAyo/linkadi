<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppTemplate extends Model
{
    use HasFactory;

    public const DEFAULT_NAME = 'event_invite_v3';

    protected $table = 'whatsapp_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
        'content_sid',
        'language',
        'category',
        'body',
        'media_url',
        'button_text',
        'variable_map',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variable_map' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function invitationVariableMap(): array
    {
        return [
            '1' => 'guest_name',
            '2' => 'event_title',
            '3' => 'event_date',
            '4' => 'event_time',
            '5' => 'venue',
            '6' => 'guest_code',
            '7' => 'invite_code',
            '8' => 'poster_path',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolvedVariableMap(): array
    {
        $map = $this->variable_map;

        return is_array($map) && $map !== [] ? $map : self::invitationVariableMap();
    }

    /**
     * @param  array<string, string>  $values
     */
    public function renderBody(array $values): string
    {
        $replacements = [];
        foreach ($values as $key => $value) {
            $replacements['{{'.$key.'}}'] = $value;
        }

        return str_replace(array_keys($replacements), array_values($replacements), $this->body);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
