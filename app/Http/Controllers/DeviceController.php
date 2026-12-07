<?php
namespace App\Http\Controllers;

use App\Models\{Campaign, Screen};
use App\Services\Playback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DeviceController extends Controller
{
    public function __construct(private Playback $playback) {}

    public function player(Screen $screen)
    {
        return view('player', compact('screen'));
    }

    public function exchange(Request $r, Screen $screen, string $action)
    {
        if ($r->is('api/*')) {
            $token = $r->bearerToken();
            abort_unless($token && $screen->token_hash && hash_equals($screen->token_hash, hash('sha256', $token)), 401);
        }
        abort_if(($r->isMethod('GET')) !== ($action === 'queue'), 405);
        return match ($action) {
            'heartbeat' => $this->playback->heartbeat($screen),
            'queue' => $this->playback->queue($screen),
            'impressions' => $this->impression($r, $screen),
        };
    }

    private function impression(Request $r, Screen $screen)
    {
        $data = $r->validate(['receipt' => 'required|string|max:2048']);
        $this->playback->log($screen, $data['receipt']);
        return response()->noContent();
    }

    public function image(Request $r, Campaign $campaign)
    {
        $data = $r->validate(['receipt' => 'required|string|max:2048']);
        $receipt = $this->playback->receipt($data['receipt']);
        abort_unless($receipt['campaign'] === $campaign->id, 403);
        $screen = Screen::findOrFail($receipt['screen']);
        abort_unless($this->playback->available($screen) && $this->playback->campaigns($screen)->contains('id', $campaign->id), 403);
        return Storage::disk('local')->response($campaign->image, null, ['Cache-Control' => 'private, no-store']);
    }
}