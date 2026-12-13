<?php

use Illuminate\Support\Facades\Route;
use App\Models\Document;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/files/documents/{document}', function (Document $document) {
    if (!$document->file_path) abort(404);

    $path = storage_path('app/public/' . $document->file_path);
    if (!file_exists($path)) abort(404);

    $mimeTypes = [
        'pdf'  => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'doc'  => 'application/msword',
    ];

    $mime        = $mimeTypes[$document->file_type] ?? 'application/octet-stream';
    $disposition = request()->query('download') ? 'attachment' : 'inline';

    return response()->file($path, [
        'Content-Type'        => $mime,
        'Content-Disposition' => $disposition . '; filename="' . $document->original_filename . '"',
    ]);
});
// Serve form upload files
Route::get('/files/form-uploads/{eventId}/{filename}', function ($eventId, $filename) {
    $path = storage_path("app/public/form-uploads/{$eventId}/{$filename}");

    if (!file_exists($path)) abort(404);

    $mime = mime_content_type($path);
    return response()->file($path, [
        'Content-Type'        => $mime,
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
    ]);
});

//venue
Route::get('/files/venue-backgrounds/{filename}', function ($filename) {
    $path = storage_path("app/public/venue-backgrounds/{$filename}");
    if (!file_exists($path)) abort(404);

    return response()->file($path, [
        'Content-Type' => mime_content_type($path),
    ]);
});

//layout venue
Route::get('/files/venue-layouts/{filename}', function ($filename) {
    $path = storage_path("app/public/venue-layouts/{$filename}");
    if (!file_exists($path)) abort(404);

    $disposition = request()->query('download') ? 'attachment' : 'inline';

    return response()->file($path, [
        'Content-Type'        => mime_content_type($path),
        'Content-Disposition' => $disposition,
    ]);
});

//certificate
Route::get('/files/certificates/{filename}', function ($filename) {
    $path = storage_path("app/public/certificates/{$filename}");
    if (!file_exists($path)) abort(404);

    $disposition = request()->query('download') ? 'attachment' : 'inline';

    return response()->file($path, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => $disposition,
    ]);
});
Route::get('/files/certificate-designs/{filename}', function ($filename) {
    $path = storage_path("app/public/certificate-designs/{$filename}");
    if (!file_exists($path)) abort(404);

    return response()->file($path, [
        'Content-Type' => mime_content_type($path),
    ]);
});