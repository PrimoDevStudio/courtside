<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();

        $bookings = Booking::with(['resource.facility', 'user.unit'])
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')
            ->lazy();

        $filename = sprintf('bookings-%s-to-%s.csv', $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($bookings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Start', 'End', 'Facility', 'Resource', 'Member', 'Email', 'Unit', 'Label', 'Status', 'Peak']);

            foreach ($bookings as $b) {
                fputcsv($out, [
                    $b->starts_at->toDateString(),
                    $b->starts_at->format('H:i'),
                    $b->ends_at->format('H:i'),
                    $b->resource->facility->name,
                    $b->resource->name,
                    $b->user->name,
                    $b->user->email,
                    $b->user->unit?->name,
                    $b->label,
                    $b->status,
                    $b->is_peak ? 'yes' : 'no',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
