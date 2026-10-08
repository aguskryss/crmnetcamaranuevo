<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContactAttachmentController extends Controller
{
    public function store(Request $request, Contact $contact)
    {
        $this->authorizeProspect($contact);

        $data = $request->validate([
            'attachment' => ['required', 'file', 'max:20480'],
        ]);

        $file = $data['attachment'];
        $name = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs("contact-attachments/{$contact->id}", $name);

        $contact->attachments()->create([
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Archivo adjunto agregado.']);
        }

        return redirect()->back()->with('success', 'Archivo adjunto agregado.');
    }

    public function download(ContactAttachment $attachment)
    {
        $this->authorizeProspect($attachment->contact);
        abort_unless(Storage::exists($attachment->path), 404);

        return Storage::download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, ContactAttachment $attachment)
    {
        $this->authorizeProspect($attachment->contact);

        Storage::delete($attachment->path);
        $attachment->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Archivo adjunto eliminado.']);
        }

        return redirect()->back()->with('success', 'Archivo adjunto eliminado.');
    }

    private function authorizeProspect(Contact $contact): void
    {
        if (request()->user()?->isAdmin()) {
            return;
        }

        abort_unless((int) $contact->user_id === (int) request()->user()?->id, 403);
    }
}
