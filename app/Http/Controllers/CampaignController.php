<?php
namespace App\Http\Controllers;

use App\Models\{Campaign, Event, Screen};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;

class CampaignController extends Controller
{
    public function index(Request $r)
    {
        return view('campaigns', ['items' => Campaign::query()->forUser($r->user())->withCount('screens')->latest('id')->paginate(15)]);
    }

    private function authorizeCampaign(Request $r, Campaign $campaign): void
    {
        abort_unless($r->user()->is_admin || $campaign->user_id === $r->user()->id, 403);
    }

    public function form(Request $r, ?Campaign $campaign = null)
    {
        if ($campaign) {
            $this->authorizeCampaign($r, $campaign);
        }
        return view('campaign-form', ['item' => $campaign ?? new Campaign, 'screens' => Screen::with('vehicle')->orderBy('code')->get()]);
    }

    public function save(Request $r, ?Campaign $campaign = null)
    {
        if ($campaign) {
            $this->authorizeCampaign($r, $campaign);
        }
        $campaign ??= new Campaign(['user_id' => $r->user()->id]);
        $data = $r->validate([
            'name' => 'required|string|max:120', 'description' => 'required|string|max:3000',
            'image' => [Rule::requiredIf(!$campaign->exists), 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
            'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'transport' => 'required|in:all,taxi,bus', 'status' => 'required|in:draft,active,paused,finished',
            'screen_ids' => 'nullable|array', 'screen_ids.*' => 'integer|distinct|exists:screens,id',
            'days' => 'required|array|min:1', 'days.*' => 'integer|distinct|between:1,7',
            'from_time' => 'required|date_format:H:i',
            'to_time' => 'required|date_format:H:i|after_or_equal:from_time',
        ]);
        $ids = $data['screen_ids'] ?? [];
        if ($data['transport'] !== 'all' && Screen::whereIn('id', $ids)
            ->whereHas('vehicle', fn ($q) => $q->where('type', '!=', $data['transport']))->exists()) {
            return back()->withInput()->withErrors(['screen_ids' => 'Выберите экраны подходящего типа транспорта.']);
        }
        unset($data['image'], $data['screen_ids']);
        $previous = $campaign->image;
        $path = $r->file('image')?->store('campaigns', 'local');
        if ($r->hasFile('image')) {
            abort_unless($path, 500, 'Не удалось сохранить изображение.');
            $data['image'] = $path;
        }
        try {
            DB::transaction(function () use ($campaign, $data, $ids) {
                $campaign->fill($data)->save();
                $campaign->screens()->sync($ids);
                Event::record('Сохранена кампания '.$campaign->name);
            });
        } catch (\Throwable $e) {
            $this->removeMedia($path);
            throw $e;
        }
        if ($path) {
            $this->removeMedia($previous);
        }
        return redirect()->route('campaigns.index')->with('notice', 'Кампания сохранена.');
    }

    public function delete(Request $r, Campaign $campaign)
    {
        $this->authorizeCampaign($r, $campaign);
        $campaign->delete();
        $this->removeMedia($campaign->image);
        Event::record('Удалена кампания '.$campaign->name);
        return back()->with('notice', 'Кампания удалена.');
    }

    private function removeMedia(?string $path): void
    {
        if ($path && str_starts_with($path, 'campaigns/')) {
            Storage::disk('local')->delete($path);
        }
    }

    public function media(Request $r, Campaign $campaign)
    {
        $this->authorizeCampaign($r, $campaign);
        return Storage::disk('local')->response($campaign->image);
    }
}