<?php
namespace App\Http\Controllers;

use App\Models\{Campaign, Event, Screen, Vehicle};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    private function impressions(Request $r)
    {
        return DB::table('impressions')->when(!$r->user()->is_admin, fn ($q) => $q->where('user_id', $r->user()->id));
    }

    public function dashboard(Request $r)
    {
        $today = now()->toDateString();
        $campaigns = Campaign::query()->forUser($r->user());
        $screens = Screen::all();
        $totals = [
            ['Транспорт', Vehicle::count(), 'vehicles', 'Единиц в парке'],
            ['Экраны онлайн', $screens->filter->connected()->count(), 'screens', 'Из '.$screens->count().' зарегистрированных'],
            ['Активные кампании', (clone $campaigns)->where('status', 'active')->where('starts_on','<=',$today)->where('ends_on','>=',$today)->count(), 'campaigns', 'В периоде размещения'],
            ['Показы', $this->impressions($r)->count(), 'analytics', 'За всё время'],
        ];
        $from = CarbonImmutable::today()->subDays(6);
        $series = $this->series($this->impressions($r), $from, CarbonImmutable::today());
        return view('dashboard', [
            'totals' => $totals, 'series' => $series,
            'events' => $r->user()->is_admin ? Event::latest('id')->limit(6)->get() : collect(),
            'campaigns' => $campaigns->latest('id')->limit(6)->get(),
            'demo' => $this->impressions($r)->where('demo', true)->exists(),
        ]);
    }

    private function period(Request $r): array
    {
        $data = $r->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
            'kind' => 'nullable|in:all,live,demo',
        ]);
        $end = CarbonImmutable::parse($data['to'] ?? now()->toDateString())->startOfDay();
        $start = isset($data['from']) ? CarbonImmutable::parse($data['from'])->startOfDay() : $end->subDays(6);
        abort_if($start->gt($end) || $start->diffInDays($end) > 365, 422, 'Укажите период до 366 дней с корректным порядком дат.');
        return [$start, $end, $data['kind'] ?? 'all'];
    }

    private function within($query, $start, $end)
    {
        return $query->where('shown_at', '>=', $start)->where('shown_at', '<', $end->addDay());
    }

    private function series($query, $start, $end): array
    {
        $daily = $this->within(clone $query, $start, $end)->selectRaw('date(shown_at) as day, count(*) as total')
            ->groupBy('day')->pluck('total', 'day');
        $series = [];
        foreach ($start->daysUntil($end) as $day) {
            $series[$day->format('d.m')] = (int) ($daily[$day->toDateString()] ?? 0);
        }
        $series[$end->format('d.m')] = (int) ($daily[$end->toDateString()] ?? 0);
        return $series;
    }

    private function filtered(Request $r): array
    {
        [$start, $end, $kind] = $this->period($r);
        $query = $this->impressions($r)->when($kind !== 'all', fn ($q) => $q->where('demo', $kind === 'demo'));
        return [$this->within($query, $start, $end), $start, $end, $kind];
    }

    public function analytics(Request $r)
    {
        [$query, $start, $end, $kind] = $this->filtered($r);
        $series = $this->series($query, $start, $end);
        $campaigns = (clone $query)->selectRaw('campaign_id, max(campaign_name) as name, count(*) as total')
            ->groupBy('campaign_id')->orderByDesc('total')->get();
        $transport = (clone $query)->selectRaw('transport, count(*) as total')->groupBy('transport')->pluck('total','transport');
        $demo = (clone $query)->where('demo', true)->count();
        return view('analytics', compact('series','campaigns','transport','start','end','kind','demo'));
    }

    public function csv(Request $r)
    {
        [$query, $start, $end] = $this->filtered($r);
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Дата','Кампания','Транспорт','Источник','Показы'], ';', '"', '');
            $rows = $query->selectRaw('date(shown_at) as day, campaign_id, max(campaign_name) as name, transport, demo, count(*) as total')
                ->groupBy('day','campaign_id','transport','demo')->orderBy('day')->cursor();
            foreach ($rows as $row) {
                $name = preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u', $row->name) ? "'".$row->name : $row->name;
                fputcsv($out, [$row->day,$name,__('transit.'.$row->transport),$row->demo ? 'Демо' : 'Виртуальный экран',$row->total], ';', '"', '');
            }
            fclose($out);
        }, 'transitads-'.$start->toDateString().'-'.$end->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function monitoring()
    {
        $ready = true;
        $screens = $events = collect();
        try {
            DB::select('select 1');
            $screens = Screen::with('vehicle')->get();
            $events = Event::latest('id')->limit(30)->get();
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            $ready = false;
        }
        return view('monitoring', compact('ready','screens','events'));
    }
}