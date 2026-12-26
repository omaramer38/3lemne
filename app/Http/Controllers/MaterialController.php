<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Subject;
use App\Models\TeacherVideoUsage;
use App\Services\BunnyStreamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    private const SAFE_INLINE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        foreach (['name', 'video_url'] as $field) {
            $raw = $request->input($field);
            if (is_string($raw)) {
                $request->merge([$field => trim($raw)]);
            }
        }

        $uploadType = $request->input('upload_type');
        if (! in_array($uploadType, ['file', 'video'], true)) {
            $uploadType = $request->hasFile('file') ? 'file' : 'video';
        }

        $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'upload_type' => ['nullable', 'in:file,video'],
            'file'        => [
                Rule::requiredIf($uploadType === 'file'),
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,jpg,jpeg,png,webp,zip,rar',
                'max:50000',
            ],
            'video_url'   => [
                Rule::requiredIf($uploadType === 'video'),
                'nullable',
                'string',
                'max:500',
            ],
            'playlist_id' => [
                'nullable',
                'integer',
                Rule::exists('playlists', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
        ]);

        if ($uploadType === 'video') {
            $rawUrl = (string) $request->input('video_url', '');
            if (! preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i', $rawUrl, $match)) {
                return back()->withErrors([
                    'video_url' => app()->getLocale() === 'ar'
                        ? 'يرجى إدخال رابط يوتيوب صحيح.'
                        : __('Please enter a valid YouTube URL.'),
                ])->withInput();
            }
            $videoId = $match[1];

            $material = $subject->materials()->create([
                'playlist_id' => $request->input('playlist_id'),
                'name'        => $request->input('name'),
                'file_path'   => $videoId,
                'file_type'   => 'youtube_video',
            ]);
        } else {
            $file     = $request->file('file');
            $teacher  = $subject->user;
            $fileSize = (int) $file->getSize();

            $teacher->checkStorageLimit($fileSize);

            $path = $file->store("subjects/{$subject->id}", 'public');
            $ext  = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) ($file->getClientOriginalExtension() ?: $file->guessExtension())) ?? 'bin');
            if ($ext === '') {
                $ext = 'bin';
            }

            try {
                $material = $subject->materials()->create([
                    'playlist_id'     => $request->input('playlist_id'),
                    'name'            => $request->input('name'),
                    'file_path'       => $path,
                    'file_size_bytes' => $fileSize,
                    'file_type'       => $ext,
                ]);
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);
                throw $e;
            }
        }

        $message = app()->getLocale() === 'ar'
            ? 'تمت إضافة المحتوى بنجاح.'
            : __('Material added successfully.');

        if ($request->wantsJson()) {
            return response()->json([
                'material' => $material,
                'message'  => $message,
            ], 201);
        }

        $anchor = $request->filled('playlist_id') ? '#playlists' : '#materials';

        return redirect()
            ->to(route('subjects.show', $subject) . $anchor)
            ->with('success', $message);
    }

    public function destroy(Material $material, BunnyStreamService $bunnyStream)
    {
        $material->loadMissing('subject:id,user_id');
        $subject = $material->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        $anchor = $material->playlist_id ? '#playlists' : '#materials';

        if ($material->isBunnyVideo()) {
            $deletedRemote = $bunnyStream->deleteVideo($material->external_video_id);
            if ($deletedRemote) {
                $usage = TeacherVideoUsage::forTeacherCurrentMonth($subject->user_id);
                $usage->update([
                    'storage_bytes' => max(0, (int) $usage->storage_bytes - (int) $material->file_size_bytes),
                ]);
            }
        } elseif ($material->file_type !== 'youtube_video' && ! empty($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()
            ->to(route('subjects.show', $subject) . $anchor)
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حذف المحتوى بنجاح.'
                : __('Material deleted successfully.'));
    }

    /**
     * Stream a material file directly through Laravel's Storage facade.
     *
     * This bypasses the need for a `storage:link` symlink entirely.
     * Pass ?download=1 to force a browser download instead of inline viewing.
     *
     * Security: only the teacher who owns the subject may access this route.
     */
    public function serve(Request $request, Material $material)
    {
        $material->loadMissing('subject:id,user_id');
        $subject = $material->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        abort_if($material->isVideo(), 404, 'File not found.');

        abort_unless(
            ! empty($material->file_path) && Storage::disk('public')->exists($material->file_path),
            404,
            'File not found.'
        );

        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $material->file_type) ?? 'bin');
        $canInline = in_array($ext, self::SAFE_INLINE_EXTENSIONS, true);
        $forceDownload = $request->boolean('download') || ! $canInline;

        // Strip CR/LF, quotes, and path separators to prevent header injection
        $safeBase = preg_replace('/[\r\n"\\\\\/]+/', '', (string) $material->name) ?? 'file';
        $safeBase = trim($safeBase) !== '' ? trim($safeBase) : 'file';
        $filename = "{$safeBase}.{$ext}";
        $disposition = ($forceDownload ? 'attachment' : 'inline') . '; filename="' . $filename . '"';

        return Storage::disk('public')->response(
            $material->file_path,
            $filename,
            [
                'Content-Disposition' => $disposition,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
