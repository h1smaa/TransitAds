<?php
namespace App\Http\Controllers;

use App\Models\{Event, Screen, Vehicle};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FleetController extends Controller
{
    public function vehicles()
    {
        return view('fleet', ['items' => Vehicle::with('screens')->orderBy('id')->paginate(20), 'equipment' => false]);
    }

    public function screens()
    {
        return view('fleet', ['items' => Screen::with(['vehicle', 'campaigns'])->orderBy('id')->paginate(20), 'equipment' => true]);
    }

    public function vehicleForm(?Vehicle $vehicle = null)
    {
        return view('fleet-form', ['item' => $vehicle ?? new Vehicle, 'equipment' => false]);
    }

    public function screenForm(?Screen $screen = null)
    {
        return view('fleet-form', ['item' => $screen ?? new Screen, 'equipment' => true, 'vehicles' => Vehicle::orderBy('plate')->get()]);
    }

    public function saveVehicle(Request $r, ?Vehicle $vehicle = null)
    {
        $vehicle ??= new Vehicle;
        $vehicle->fill($r->validate([
            'type' => 'required|in:taxi,bus', 'make' => 'required|string|max:60',
            'model' => 'required|string|max:60', 'route' => 'required|string|max:150',
            'plate' => ['required','string','max:20', Rule::unique('vehicles')->ignore($vehicle->id)],
            'status' => 'required|in:service,maintenance',
        ]))->save();
        Event::record('Сохранён транспорт '.$vehicle->plate);
        return redirect()->route('vehicles.index')->with('notice', 'Транспорт сохранён.');
    }

    public function saveScreen(Request $r, ?Screen $screen = null)
    {
        $screen ??= new Screen;
        $screen->fill($r->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'code' => ['required','alpha_dash:ascii','max:40', Rule::unique('screens')->ignore($screen->id)],
        ]))->save();
        Event::record('Сохранён экран '.$screen->code);
        return redirect()->route('screens.index')->with('notice', 'Экран сохранён.');
    }

    public function deleteVehicle(Vehicle $vehicle)
    {
        if ($vehicle->screens()->exists()) {
            return back()->withErrors(['vehicle' => 'Сначала перенесите или удалите привязанные экраны.']);
        }
        $vehicle->delete();
        Event::record('Удалён транспорт '.$vehicle->plate);
        return back()->with('notice', 'Транспорт удалён.');
    }

    public function deleteScreen(Screen $screen)
    {
        $screen->delete();
        Event::record('Удалён экран '.$screen->code);
        return back()->with('notice', 'Экран удалён.');
    }

    public function status(Request $r, Screen $screen)
    {
        $status = $r->validate(['status' => 'required|in:online,offline,error'])['status'];
        $screen->update(['status' => $status, 'last_seen' => $status === 'online' ? now() : $screen->last_seen]);
        Event::record('Изменено состояние экрана '.$screen->code.' — '.__('transit.'.$status), $status === 'error' ? 'error' : 'info');
        return back()->with('notice', 'Состояние обновлено.');
    }

    public function token(Screen $screen)
    {
        $token = Str::random(64);
        $screen->update(['token_hash' => hash('sha256', $token)]);
        Event::record('Выпущен токен экрана '.$screen->code);
        return back()->with('device_token', $token)->with('device_code', $screen->code);
    }
}