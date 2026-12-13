<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\EventForm;
use App\Models\FormSubmission;

class PublicController extends Controller
{
    // List semua event yang published
    public function events()
    {
        $events = Event::with('organization:id,name,logo')
            ->whereIn('status', ['published', 'ongoing', 'completed'])
            ->latest()
            ->get()
            ->map(function ($event) {
                return [
                    'id'           => $event->id,
                    'name'         => $event->name,
                    'slug'         => $event->slug,
                    'theme'        => $event->theme,
                    'category'     => $event->category,
                    'location'     => $event->location,
                    'start_date'   => $event->start_date,
                    'end_date'     => $event->end_date,
                    'quota'        => $event->quota,
                    'description'  => $event->description,
                    'banner'       => $event->banner,
                    'logo'         => $event->logo,
                    'status'       => $event->status,
                    'organization' => $event->organization,
                    'participants_count' => $event->participants()->count(),
                ];
            });

        return response()->json(['data' => $events]);
    }

    public function eventForms(string $slug)
    {
        $event = Event::where('slug', $slug)
            ->whereIn('status', ['published', 'ongoing'])
            ->firstOrFail();

        $forms = \App\Models\EventForm::where('event_id', $event->id)
            ->where('is_active', true)
            ->withCount('submissions')
            ->get()
            ->map(function ($form) {
                $isFull   = $form->quota > 0 && $form->submissions_count >= $form->quota;
                $isClosed = $form->closes_at && now()->isAfter($form->closes_at);

                return [
                    'id'                => $form->id,
                    'title'             => $form->title,
                    'description'       => $form->description,
                    'type'              => $form->type,
                    'quota'             => $form->quota,
                    'submissions_count' => $form->submissions_count,
                    'is_full'           => $isFull,
                    'is_closed'         => $isClosed,
                    'can_submit'        => !$isFull && !$isClosed,
                ];
            });

        return response()->json(['data' => $forms]);
    }

    // Detail event publik
    public function eventDetail(string $slug)
    {
        $event = Event::with('organization:id,name,logo,description')
            ->where('slug', $slug)
            ->whereIn('status', ['published', 'ongoing', 'completed'])
            ->firstOrFail();

        $participants = $event->participants()->count();
        $attended     = $event->participants()->where('status', 'attended')->count();

        $tournaments = Tournament::where('event_id', $event->id)
            ->withCount('teams')
            ->get(['id', 'name', 'game', 'format', 'max_teams', 'prize_pool', 'status']);

        $documents = Document::where('event_id', $event->id)
            ->whereIn('category', ['proposal', 'rundown'])
            ->get(['id', 'title', 'category', 'file_type', 'created_at']);

        // Ambil semua form aktif untuk event ini
        $forms = \App\Models\EventForm::where('event_id', $event->id)
            ->where('is_active', true)
            ->withCount('submissions')
            ->get(['id', 'title', 'description', 'type', 'quota', 'closes_at', 'generate_qr']);

        return response()->json([
            'data' => [
                'event'       => $event,
                'stats'       => [
                    'participants' => $participants,
                    'attended'     => $attended,
                    'remaining'    => max(0, $event->quota - $participants),
                ],
                'tournaments' => $tournaments,
                'documents'   => $documents,
                'forms'       => $forms,
            ]
        ]);
    }

    // Get form publik
    public function getForm(int $formId)
    {
        $form = EventForm::with('fields')
            ->where('id', $formId)
            ->where('is_active', true)
            ->firstOrFail();

        // Cek apakah form masih buka
        if ($form->closes_at && now()->isAfter($form->closes_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Form sudah ditutup'
            ], 422);
        }

        return response()->json(['data' => $form]);
    }

    // Submit form publik
    public function submitForm(Request $request, int $formId)
    {
        $form = EventForm::with('fields')
            ->where('id', $formId)
            ->where('is_active', true)
            ->firstOrFail();

        // Cek quota
        if ($form->quota > 0 && $form->submissions()->count() >= $form->quota) {
            return response()->json([
                'success' => false,
                'message' => 'Kuota form sudah penuh'
            ], 422);
        }

        $data   = $request->input('data', []);
        $errors = [];

        // Validasi field required
        foreach ($form->fields as $field) {
            if ($field->required && $field->type !== 'section') {
                $val = $field->type === 'file'
                    ? $request->file('files.' . $field->field_key)
                    : ($data[$field->field_key] ?? null);

                if (empty($val)) {
                    $errors[$field->field_key] = $field->label . ' wajib diisi';
                }
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon lengkapi semua field yang wajib diisi',
                'errors'  => $errors
            ], 422);
        }

        // Cek duplikat email
        $emailField = $form->fields->firstWhere('type', 'email');
        if ($emailField && !empty($data[$emailField->field_key])) {
            $exists = FormSubmission::where('event_form_id', $formId)
                ->where('submitted_email', $data[$emailField->field_key])
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email sudah pernah submit form ini'
                ], 422);
            }
        }

        // Generate QR
        $qrCode  = null;
        $qrImage = null;
        if ($form->generate_qr) {
            $qrCode  = 'FORM-' . strtoupper(\Illuminate\Support\Str::random(10));
            $qrImage = base64_encode(
                \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')
                    ->size(300)
                    ->generate($qrCode)
            );
        }

        // Ambil nama & email
        $nameField      = $form->fields->firstWhere('field_key', 'nama_lengkap')
                    ?? $form->fields->firstWhere('type', 'text');
        $submittedName  = $nameField  ? ($data[$nameField->field_key]  ?? null) : null;
        $submittedEmail = $emailField ? ($data[$emailField->field_key] ?? null) : null;

        // Simpan submission
        $submission = FormSubmission::create([
            'event_form_id'   => $formId,
            'data'            => $data,
            'qr_code'         => $qrCode,
            'status'          => 'pending',
            'submitted_name'  => $submittedName,
            'submitted_email' => $submittedEmail,
        ]);

        // Handle file uploads — simpan ke Document Center
        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $fieldKey => $file) {
                $allowedMimes = [
                    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                    'video/mp4', 'video/mpeg', 'video/quicktime',
                    'audio/mpeg', 'audio/wav', 'audio/ogg',
                    'application/pdf',
                ];

                if (!in_array($file->getMimeType(), $allowedMimes)) continue;

                $extension    = $file->getClientOriginalExtension();
                $originalName = $file->getClientOriginalName();
                $fileName     = time() . '_' . \Illuminate\Support\Str::slug(
                    pathinfo($originalName, PATHINFO_FILENAME)
                ) . '.' . $extension;

                $filePath = $file->storeAs(
                    'form-uploads/' . $form->event_id,
                    $fileName,
                    'public'
                );

                // Tentukan file_type group
                $mime      = $file->getMimeType();
                $fileType  = str_starts_with($mime, 'image/') ? 'image'
                        : (str_starts_with($mime, 'video/') ? 'video'
                        : (str_starts_with($mime, 'audio/') ? 'audio'
                        : 'pdf'));

                // Simpan ke Document Center
                $doc = \App\Models\Document::create([
                    'event_id'           => $form->event_id,
                    'form_submission_id' => $submission->id,
                    'form_title'         => $form->title,
                    'title'              => $submittedName
                                        ? "{$submittedName} — {$originalName}"
                                        : $originalName,
                    'category'           => 'form_upload',
                    'content'            => '',
                    'generated_by'       => 'form',
                    'file_path'          => $filePath,
                    'file_type'          => $fileType,
                    'original_filename'  => $originalName,
                ]);

                $uploadedFiles[] = [
                    'field_key' => $fieldKey,
                    'filename'  => $originalName,
                    'doc_id'    => $doc->id,
                ];

                // Update data submission dengan info file
                $data[$fieldKey] = $originalName;
            }

            // Update submission data dengan nama file
            $submission->update(['data' => $data]);
        }

        return response()->json([
            'success'        => true,
            'message'        => 'Form berhasil disubmit! Terima kasih.',
            'submission'     => $submission,
            'qr_image'       => $qrImage ? 'data:image/png;base64,' . $qrImage : null,
            'qr_code'        => $qrCode,
            'uploaded_files' => $uploadedFiles,
        ]);
    }

    // Registrasi peserta publik
    public function register(Request $request, string $slug)
    {
        $event = Event::where('slug', $slug)
            ->whereIn('status', ['published', 'ongoing'])
            ->firstOrFail();

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email',
            'phone'         => 'nullable|string',
            'institution'   => 'nullable|string',
            'referral_code' => 'nullable|string', // ← tambahkan
        ]);

        // Cek kuota & duplikat email ... (kode yang sudah ada)

        $qrCode = 'EVT-' . strtoupper(\Illuminate\Support\Str::random(10));

        // Cari siapa yang mereferral
        $referredBy = null;
        if (!empty($validated['referral_code'])) {
            $referrer = Participant::where('referral_code', $validated['referral_code'])
                ->where('event_id', $event->id)
                ->first();
            if ($referrer) $referredBy = $referrer->id;
        }

        $participant = $event->participants()->create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'phone'       => $validated['phone'] ?? null,
            'institution' => $validated['institution'] ?? null,
            'qr_code'     => $qrCode,
            'status'      => 'registered',
            'referred_by' => $referredBy,
        ]);

        // Generate referral code untuk peserta baru
        $gamification = app(\App\Services\GamificationService::class);
        $gamification->generateReferralCode($participant);

        // Poin form submission
        $gamification->addPoints($participant, 'form_submitted');

        // Poin untuk referrer (yang mengajak)
        if ($referredBy) {
            $referrer = Participant::find($referredBy);
            if ($referrer) {
                $gamification->addPoints($referrer, 'referral_success', "Berhasil mengajak {$participant->name}");
            }
            // Poin bonus untuk yang baru bergabung via referral
            $gamification->addPoints($participant, 'referral_joined', 'Bergabung via referral');
        }

        $qrImage = base64_encode(
            \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')->size(300)->generate($qrCode)
        );

        $participant = $participant->fresh();

        return response()->json([
            'success'       => true,
            'message'       => 'Registrasi berhasil!',
            'participant'   => $participant,
            'qr_image'      => 'data:image/png;base64,' . $qrImage,
            'qr_code'       => $qrCode,
            'referral_code' => $participant->referral_code,
            'points_earned' => $participant->total_points,
        ]);
    }

    // Cek status registrasi
    public function checkRegistration(Request $request, string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        $request->validate([
            'email' => 'required|email'
        ]);

        $participant = $event->participants()
            ->where('email', $request->email)
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak ditemukan.'
            ]);
        }

        $qrImage = base64_encode(
            \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')
                ->size(300)
                ->generate($participant->qr_code)
        );

        return response()->json([
            'success'     => true,
            'participant' => $participant,
            'qr_image'    => 'data:image/png;base64,' . $qrImage,
        ]);
    }

    //venuemaps
    public function venueMap(string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        $map = \App\Models\VenueMap::where('event_id', $event->id)
            ->where('is_published', true)
            ->with('elements')
            ->first();

        if (!$map) {
            return response()->json(['message' => 'Venue map belum tersedia'], 404);
        }

        return response()->json(['data' => $map]);
    }

    //venue layouts
    public function venueLayouts(string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        $layouts = \App\Models\VenueLayout::where('event_id', $event->id)
            ->where('is_published', true)
            ->get();

        return response()->json(['data' => $layouts]);
    }
}