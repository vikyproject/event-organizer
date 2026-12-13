<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poll extends Model
{
    protected $fillable = [
        'live_session_id', 'question', 'options',
        'is_active', 'show_results', 'multiple_choice',
    ];

    protected $casts = [
        'options'         => 'array',
        'is_active'       => 'boolean',
        'show_results'    => 'boolean',
        'multiple_choice' => 'boolean',
    ];

    public function votes()   { return $this->hasMany(PollVote::class); }
    public function session() { return $this->belongsTo(LiveSession::class, 'live_session_id'); }

    public function getResultsAttribute(): array
    {
        $votes   = $this->votes;
        $results = array_fill(0, count($this->options), 0);

        foreach ($votes as $vote) {
            foreach ($vote->selected_options as $optionIndex) {
                if (isset($results[$optionIndex])) {
                    $results[$optionIndex]++;
                }
            }
        }

        $total = $votes->count();

        return array_map(function ($count, $index) use ($total) {
            return [
                'option'     => $this->options[$index],
                'count'      => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100) : 0,
            ];
        }, $results, array_keys($results));
    }
}