<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode hanya-lihat (read-only) untuk perusahaan yang masa aktif / free trial-nya habis.
 *
 * Semua halaman tetap bisa dibuka (GET), tapi aksi create / edit / delete (POST, PUT,
 * PATCH, DELETE) ditolak dengan popup "Masa aktif habis" yang mengarah ke perpanjangan,
 * kecuali aksi yang tidak mengubah data kerja: billing (perpanjang), logout, tandai sudah
 * dibaca, ganti modul, dsb. Dipasang di grup web & api (lihat bootstrap/app.php).
 */
class CheckActiveAccess
{
    /** Route web (nama) yang tetap boleh POST/PUT/PATCH/DELETE saat masa aktif habis. */
    private const ALLOWED_ROUTES = [
        'logout', 'billing.*', 'verification.*', 'switch.package', 'push.subscribe',
        'notifications.markRead', 'notifications.markAllRead',
        'chat.markRead', 'messages.read', 'forums.read', 'ai.chat',
    ];

    /** Path API yang tetap boleh menulis saat masa aktif habis. */
    private const ALLOWED_API_PATHS = [
        'api/auth/*', 'api/billing/*', 'api/notifications/*', 'api/projects/*/chat/read',
        'api/messages/*/read', 'api/forums/*/read',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $this->isAllowed($request)) {
            return $next($request);
        }

        $user = $request->user() ?? $request->user('sanctum');
        if (! $user instanceof User || $user->is_super_admin || ! $user->isCompanyExpired()) {
            return $next($request);
        }

        $notice = self::notice();

        if ($this->wantsJson($request)) {
            return response()->json([
                'ok'          => false,
                'read_only'   => true,
                'message'     => $notice['message'],
                'error'       => $notice['message'],
                'upgrade_url' => $notice['url'],
                'plan_limit'  => $notice,
            ], 403);
        }

        return back()->withInput($request->except(['password', 'password_confirmation', '_token']))
            ->with('plan_limit', $notice);
    }

    /** Payload popup (format sama dengan PlanLimits::limitNotice → window.showUpgradePrompt). */
    public static function notice(): array
    {
        return [
            'title'        => 'Subscription expired',
            'message'      => "Your company's subscription / free trial has expired, so you can only view data for now. "
                . 'Creating, editing, and deleting are disabled until you renew.',
            'url'          => route('billing.renew'),
            'confirm_text' => 'Renew Now',
            'cancel_text'  => 'Maybe later',
        ];
    }

    /** Perusahaan user yang sedang login sedang dalam mode hanya-lihat. */
    public static function isReadOnly(?User $user = null): bool
    {
        $user ??= Auth::user();

        return $user && ! $user->is_super_admin && $user->isCompanyExpired();
    }

    /**
     * Request dari fetch()/XHR dibalas JSON 403 (dibaca interceptor di layout → popup), termasuk
     * fetch yang tidak mengirim header Accept/X-Requested-With: browser menandainya dengan
     * Sec-Fetch-Mode selain "navigate". Tanpa ini fetch tsb. menerima redirect HTML (200) dan
     * mengira penyimpanan berhasil.
     */
    private function wantsJson(Request $request): bool
    {
        $fetchMode = $request->header('Sec-Fetch-Mode');

        return $request->expectsJson() || $request->ajax() || $request->is('api/*')
            || ($fetchMode !== null && $fetchMode !== 'navigate');
    }

    private function isAllowed(Request $request): bool
    {
        return $request->is('api/*')
            ? $request->is(...self::ALLOWED_API_PATHS)
            : ($request->routeIs(...self::ALLOWED_ROUTES) || ! $request->route()?->getName() && $request->is('logout'));
    }
}
