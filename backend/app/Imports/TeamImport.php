<?php

namespace App\Imports;

use App\Models\Team;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;

class TeamImport implements
    ToModel,
    WithHeadingRow,
    WithValidation,
    SkipsOnError
{
    use SkipsErrors;

    protected int $tournamentId;
    protected int $maxTeams;
    protected array $imported = [];
    protected array $skipped  = [];

    public function __construct(int $tournamentId, int $maxTeams)
    {
        $this->tournamentId = $tournamentId;
        $this->maxTeams     = $maxTeams;
    }

    public function model(array $row)
    {
        // Cek kapasitas
        $current = Team::where('tournament_id', $this->tournamentId)->count();
        if ($current >= $this->maxTeams) {
            $this->skipped[] = $row['nama_tim'] . ' (kuota penuh)';
            return null;
        }

        // Cek duplikat nama tim
        $exists = Team::where('tournament_id', $this->tournamentId)
            ->where('name', $row['nama_tim'])
            ->exists();

        if ($exists) {
            $this->skipped[] = $row['nama_tim'] . ' (duplikat)';
            return null;
        }

        $this->imported[] = $row['nama_tim'];

        return new Team([
            'tournament_id'  => $this->tournamentId,
            'name'           => $row['nama_tim'],
            'contact_person' => $row['contact_person'],
            'contact_phone'  => $row['no_hp'] ?? null,
            'seed'           => $current + 1,
            'status'         => 'registered',
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_tim'       => 'required|string',
            'contact_person' => 'required|string',
        ];
    }

    public function getImported(): array { return $this->imported; }
    public function getSkipped(): array  { return $this->skipped; }
}