<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ListingReports\ListingReportResource;
use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Resources\RoomRequests\RoomRequestResource;
use App\Models\ListingReport;
use App\Models\RoomRequest;
use App\Queries\NeedsFollowUp;
use App\Queries\NeedsVerification;
use App\Queries\RentedThisMonth;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $new = RoomRequest::where('status', 'new')->count();
        $followUp = NeedsFollowUp::query()->count();
        $verification = NeedsVerification::query()->count();
        $reports = ListingReport::whereNull('handled_at')->count();
        $rentedThisMonth = RentedThisMonth::query()->count();

        return [
            Stat::make('New requests', $new)
                ->description('View list')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->color($new > 0 ? 'warning' : 'gray')
                ->url(RoomRequestResource::getUrl('index', ['filters' => ['status' => ['value' => 'new']]])),

            Stat::make('Needs follow-up', $followUp)
                ->description('View list')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->color($followUp > 0 ? 'warning' : 'gray')
                ->url(RoomRequestResource::getUrl('index', ['filters' => ['needs_follow_up' => ['isActive' => true]]])),

            Stat::make('Needs verification', $verification)
                ->description('View list')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->color($verification > 0 ? 'warning' : 'gray')
                ->url(ListingResource::getUrl('index', ['filters' => ['needs_verification' => ['isActive' => true]]])),

            Stat::make('Visitor reports', $reports)
                ->description('View list')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->color($reports > 0 ? 'warning' : 'gray')
                ->url(ListingReportResource::getUrl('index')),

            Stat::make('Rented this month', $rentedThisMonth)
                ->description('View list')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->url(ListingResource::getUrl('index', ['filters' => ['rented_this_month' => ['isActive' => true]]])),
        ];
    }
}