<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Kartu nama digital publik untuk anggota tim (/team/{slug}).
 * Data diambil dari resources/data/team.json.
 */
class TeamCardWebController extends Controller
{
    public function show(string $slug)
    {
        [$company, $member] = $this->find($slug);

        return view('team.card', [
            'company' => $company,
            'member'  => $member,
            'vcard'   => $this->buildVCard($company, $member),
        ]);
    }

    public function vcard(string $slug): Response
    {
        [$company, $member] = $this->find($slug);

        $filename = Str::slug($member['full_name'], '_') . '_' . Str::slug($company['name'] ?? 'contact', '_') . '.vcf';

        return response($this->buildVCard($company, $member))
            ->header('Content-Type', 'text/vcard; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function find(string $slug): array
    {
        $data = json_decode(file_get_contents(resource_path('data/team.json')), true) ?? [];

        $member = collect($data['members'] ?? [])->firstWhere('slug', $slug);
        abort_unless($member, 404);

        $phone = preg_replace('/\D/', '', $member['phone'] ?? '');
        $member['phone_e164']    = $phone ? '+' . $phone : null;
        $member['phone_display'] = $this->formatPhone($phone);
        $member['full_name']     = trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? ''));

        return [$data['company'] ?? [], $member];
    }

    /** 6281211955805 -> +62 812-1195-5805 */
    private function formatPhone(string $digits): ?string
    {
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '62')) {
            $local = substr($digits, 2);
            return '+62 ' . trim(implode('-', array_filter([
                substr($local, 0, 3), substr($local, 3, 4), substr($local, 7),
            ])));
        }
        return '+' . $digits;
    }

    private function buildVCard(array $company, array $member): string
    {
        $esc = fn (?string $v) => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], (string) $v);

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:' . $esc($member['last_name'] ?? '') . ';' . $esc($member['first_name'] ?? '') . ';;;',
            'FN:' . $esc($member['full_name']),
            !empty($company['name']) ? 'ORG:' . $esc($company['name']) : null,
            !empty($member['title']) ? 'TITLE:' . $esc($member['title']) : null,
            $member['phone_e164'] ? 'TEL;TYPE=CELL:' . $member['phone_e164'] : null,
            !empty($member['email']) ? 'EMAIL;TYPE=INTERNET:' . $member['email'] : null,
            !empty($company['website']) ? 'URL:' . $company['website'] : null,
            'END:VCARD',
        ];

        return implode("\r\n", array_filter($lines)) . "\r\n";
    }
}
