<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $request->validate([
            'name'        => 'required|string|max:255',
            'upload_type' => 'nullable|in:file,video',
            'file'        => 'required_without:video_url|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,jpg,jpeg,png,webp,zip,rar|max:50000',
            'video_url'   => 'required_without:file|string|max:500',
            'playlist_id' => [
                'nullable',
                Rule::exists('playlists', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
        ]);

        $uploadType = $request->upload_type ?? ($request->hasFile('file') ? 'file' : 'video');

        if ($uploadType === 'video') {
            $rawUrl = trim((string) $request->video_url);
            if (!preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i', $rawUrl, $match)) {
                return back()->withErrors([
                    'video_url' => app()->getLocale() === 'ar'
                        ? 'يرجى إدخال رابط يوتيوب صحيح.'
                        : 'Please enter a valid YouTube URL.',
                ])->withInput();
            }
            $videoId = $match[1];

            $material = $subject->materials()->create([
                'playlist_id' => $request->playlist_id,
                'name'        => $request->name,
                'file_path'   => $videoId,
                'file_type'   => 'youtube_video',
            ]);
        } else {
            $file     = $request->file('file');
            $teacher  = $subject->user;
            $fileSize = (int) $file->getSize();

            $teacher->checkStorageLimit($fileSize);

            $path = $file->store("subjects/{$subject->id}", 'public');
            $ext  = $file->getClientOriginalExtension();

            $material = $subject->materials()->create([
                'playlist_id'     => $request->playlist_id,
                'name'            => $request->name,
                'file_path'       => $path,
                'file_size_bytes' => $fileSize,
                'file_type'       => $ext,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'material' => $material,
                'message'  => 'Material added successfully.',
            ], 201);
        }

        return back()->with('success', 'Material added successfully.');
    }

    public function destroy(Material $material, \App\Services\BunnyStreamService $bunnyStream)
    {
        $subject = $material->subject;
        $this->authorize('update', $subject);

        if ($material->isBunnyVideo()) {
            $bunnyStream->deleteVideo($material->external_video_id);
            $usage = \App\Models\TeacherVideoUsage::forTeacherCurrentMonth($subject->user_id);
            $usage->update([
                'storage_bytes' => max(0, (int) $usage->storage_bytes - (int) $material->file_size_bytes),
            ]);
        } elseif ($material->file_type !== 'youtube_video' && Storage::disk('public')->exists($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()->route('subjects.show', $subject)->with('success', 'Material deleted successfully.');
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
        $subject = $material->subject;
        $this->authorize('update', $subject);

        abort_unless(
            Storage::disk('public')->exists($material->file_path),
            404,
            'File not found.'
        );

        $forceDownload = $request->boolean('download');

        // Strip double-quotes to keep Content-Disposition header valid
        $filename    = str_replace('"', '', $material->name . '.' . $material->file_type);
        $disposition = ($forceDownload ? 'attachment' : 'inline') . '; filename="' . $filename . '"';

        return Storage::disk('public')->response(
            $material->file_path,
            $filename,
            ['Content-Disposition' => $disposition]
        );
    }
}
