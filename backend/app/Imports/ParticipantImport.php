<?php

namespace App\Imports;

use App\Models\Participant;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\WithSkipDuplicates;

class ParticipantImport implements
    ToModel,
    WithHeadingRow,
    WithValidation,
    SkipsOnError
{
    use SkipsErrors;

    protected int $eventId;
    protected array $imported = [];
    protected array $skipped  = [];

    public function __construct(int $eventId)
    {
        $this->eventId = $eventId;
    }

    public function model(array $row)
    {
        // Cek duplikat email di event ini
        $exists = Participant::where('event_id', $this->eventId)
            ->where('email', $row['email'])
            ->exists();

        if ($exists) {
            $this->skipped[] = $row['email'];
            return null;
        }

        $this->imported[] = $row['email'];

        return new Participant([
            'event_id'    => $this->eventId,
            'name'        => $row['nama'],
            'email'       => $row['email'],
            'phone'       => $row['no_hp'] ?? null,
            'institution' => $row['institusi'] ?? null,
            'qr_code'     => 'EVT-' . strtoupper(Str::random(10)),
            'status'      => 'registered',
        ]);
    }

    public function rules(): array
    {
        return [
            'nama'  => 'required|string',
            'email' => 'required|email',
        ];
    }

    public function getImported(): array { return $this->imported; }
    public function getSkipped(): array  { return $this->skipped; }
}