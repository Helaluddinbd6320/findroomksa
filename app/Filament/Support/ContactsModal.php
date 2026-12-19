<?php

namespace App\Filament\Support;

use App\Models\Flat;
use App\Support\AuditLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

/**
 * Admin-only popup content: full contact numbers and the location link of a flat.
 * Opening it is recorded in the activity log (at most once per 30 s per admin and flat).
 */
final class ContactsModal
{
    public static function html(?Flat $flat): HtmlString
    {
        if (! $flat || ! auth()->user()?->can('update', $flat)) {
            return new HtmlString('');
        }

        if (Cache::add('contacts-opened:'.auth()->id().':'.$flat->getKey(), 1, 30)) {
            AuditLog::phoneUnmasked($flat, 'contacts');
        }

        $button = 'display:inline-block;padding:4px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;margin:4px 6px 0 0;background:#fff;color:#111827;text-decoration:none;cursor:pointer';
        $copy = "navigator.clipboard.writeText(this.dataset.copy);this.textContent='Copied';";
        $html = '';

        foreach ($flat->contacts as $contact) {
            $phone = (string) $contact->phone;
            $digits = preg_replace('/\D+/', '', $phone);

            $html .= '<div style="padding:10px 0;border-bottom:1px solid #e5e7eb">'
                .'<div style="font-weight:600">'.e($contact->role->getLabel()).': '.e($contact->name).'</div>';

            if ($phone !== '') {
                $html .= '<div style="margin-top:2px">'.e($phone).'</div>'
                    .'<button type="button" style="'.$button.'" data-copy="'.e($phone).'" onclick="'.e($copy).'">Copy number</button>'
                    .'<a style="'.$button.'" href="https://wa.me/'.e($digits).'" target="_blank" rel="noopener">WhatsApp</a>';
            }

            $html .= '</div>';
        }

        if ($flat->contacts->isEmpty()) {
            $html .= '<p>No contacts yet. Add them on the flat page.</p>';
        }

        $location = (string) $flat->location_url;

        $html .= '<div style="padding-top:12px"><div style="font-weight:600">Location</div>';

        if (preg_match('#^https?://#i', $location)) {
            $html .= '<a style="'.$button.'" href="'.e($location).'" target="_blank" rel="noopener">Open in Maps</a>'
                .'<button type="button" style="'.$button.'" data-copy="'.e($location).'" onclick="'.e($copy).'">Copy link</button>';
        } else {
            $html .= '<p>No location link yet.</p>';
        }

        return new HtmlString($html.'</div>');
    }
}