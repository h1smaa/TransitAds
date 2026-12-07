<?php
namespace App\Services;

use App\Models\{Event, Screen};
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\{Crypt, DB};
use Illuminate\Support\Str;

class Playback
{
    public function campaigns(Screen $screen)
    {
        $time = now();
        return $screen->campaigns()->where('status', 'active')
            ->where('starts_on', '<=', $time->toDateString())
            ->where('ends_on', '>=', $time->toDateString())
            ->whereIn('transport', ['all', $screen->vehicle->type])
            ->where('from_time', '<=', $time->format('H:i'))
            ->where('to_time', '>=', $time->format('H:i'))
            ->orderBy('campaigns.id')->get()
            ->filter(fn ($campaign) => in_array($time->dayOfWeekIso, array_map('intval', $campaign->days), true));
    }

    public function available(Screen $screen): bool
    {
        return $screen->status === 'online' && $screen->vehicle->status === 'service';
    }

    public function heartbeat(Screen $screen): array
    {
        if (!$this->available($screen)) {
            return ['online' => false];
        }
        if (!$screen->connected()) {
            Event::record('Подключился экран '.$screen->code);
        }
        $screen->update(['last_seen' => now()]);
        return ['online' => true];
    }

    public function queue(Screen $screen): array
    {
        if (!$this->available($screen) || !$screen->connected()) {
            return ['online' => false, 'items' => []];
        }
        return ['online' => true, 'items' => $this->campaigns($screen)->map(function ($campaign) use ($screen) {
            $receipt = Crypt::encrypt([
                'id' => Str::uuid()->toString(), 'screen' => $screen->id, 'campaign' => $campaign->id,
                'issued' => now()->timestamp,
            ]);
            $url = str_starts_with($campaign->image, 'demo/') ? asset($campaign->image)
                : route('device.image', ['campaign' => $campaign, 'receipt' => $receipt]);
            return ['name' => $campaign->name, 'image' => $url, 'receipt' => $receipt, 'seconds' => 8];
        })->values()];
    }

    public function receipt(string $value): array
    {
        try {
            $receipt = Crypt::decrypt($value);
        } catch (DecryptException) {
            abort(422, 'Недействительное подтверждение показа.');
        }
        abort_if($receipt['issued'] < now()->subMinutes(10)->timestamp, 422, 'Подтверждение просрочено.');
        return $receipt;
    }

    public function log(Screen $screen, string $value): void
    {
        $receipt = $this->receipt($value);
        abort_unless($receipt['screen'] === $screen->id, 403);
        if (DB::table('impressions')->where('receipt', $receipt['id'])->exists()) {
            return;
        }
        abort_unless($this->available($screen) && $screen->connected(), 409);
        abort_if(now()->timestamp - $receipt['issued'] < 8, 422, 'Показ ещё не завершён.');
        $campaign = $this->campaigns($screen)->firstWhere('id', $receipt['campaign']);
        abort_unless($campaign, 409);
        DB::table('impressions')->insertOrIgnore([
            'receipt' => $receipt['id'], 'screen_id' => $screen->id,
            'campaign_id' => $campaign->id, 'user_id' => $campaign->user_id,
            'campaign_name' => $campaign->name, 'transport' => $screen->vehicle->type,
            'shown_at' => now(),
        ]);
    }
}