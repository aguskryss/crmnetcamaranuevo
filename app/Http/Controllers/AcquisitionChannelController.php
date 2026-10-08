<?php

namespace App\Http\Controllers;

use App\Models\AcquisitionChannel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcquisitionChannelController extends Controller
{
    public function index(Request $request)
    {
        $channels = AcquisitionChannel::query()
            ->withCount('contacts')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('acquisition-channels.index', [
            'channels' => $channels,
            'newChannel' => new AcquisitionChannel(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        AcquisitionChannel::create($this->validatedData($request));

        return redirect()->route('acquisition-channels.index')->with('success', 'Canal creado.');
    }

    public function update(Request $request, AcquisitionChannel $acquisitionChannel)
    {
        $acquisitionChannel->update($this->validatedData($request, $acquisitionChannel));

        return redirect()->route('acquisition-channels.index')->with('success', 'Canal actualizado.');
    }

    public function destroy(AcquisitionChannel $acquisitionChannel)
    {
        $acquisitionChannel->delete();

        return redirect()->route('acquisition-channels.index')->with('success', 'Canal eliminado.');
    }

    private function validatedData(Request $request, ?AcquisitionChannel $channel = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('acquisition_channels')->ignore($channel)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
