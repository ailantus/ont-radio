<?php
declare(strict_types=1);

final class RouterRegistration
{
    public static function pages(Router $r): void
    {
        // ---- Genel ----
        $r->get('/', fn() => Pages::home());
        $r->get('/radyo', fn() => Pages::radio());
        $r->get('/radio', fn() => redirect('/radyo'));
        $r->get('/top', fn() => Pages::top());
        $r->get('/en-cok-dinlenen', fn() => redirect('/top'));
        $r->get('/program', fn() => Pages::schedule());
        $r->get('/schedule', fn() => redirect('/program'));
        $r->get('/haberler', fn() => Pages::newsList());
        $r->get('/haberler/{slug}', fn($p) => Pages::newsShow($p['slug']));
        $r->get('/istek', fn() => Pages::requests());
        $r->get('/sohbet', fn() => Pages::shoutbox());
        $r->get('/hakkinda', fn() => Pages::about());
        $r->get('/calma-listeleri', fn() => Pages::playlists());
        $r->get('/calma-listeleri/{id}', fn($p) => Pages::playlistShow((int) $p['id']));
        $r->get('/uye/{username}', fn($p) => Pages::publicProfile($p['username']));

        // ---- Auth ----
        $r->get('/giris', fn() => Pages::login());
        $r->post('/giris', fn() => Pages::loginPost());
        $r->get('/kayit', fn() => Pages::register());
        $r->post('/kayit', fn() => Pages::registerPost());
        $r->post('/cikis', fn() => Pages::logoutPost());

        // ---- Üye paneli ----
        $r->get('/panel', fn() => Pages::panelDashboard());
        $r->get('/panel/profil', fn() => Pages::panelProfile());
        $r->post('/panel/profil', fn() => Pages::panelProfilePost());
        $r->get('/panel/sifre', fn() => Pages::panelPassword());
        $r->post('/panel/sifre', fn() => Pages::panelPasswordPost());
        $r->get('/panel/favoriler', fn() => Pages::panelFavorites());
        $r->get('/panel/calma-listeleri', fn() => Pages::panelPlaylists());
        $r->post('/panel/calma-listeleri', fn() => Pages::panelPlaylistCreate());
        $r->get('/panel/calma-listeleri/{id}', fn($p) => Pages::panelPlaylistShow((int) $p['id']));
        $r->post('/panel/calma-listeleri/{id}/duzenle', fn($p) => Pages::panelPlaylistUpdate((int) $p['id']));
        $r->post('/panel/calma-listeleri/{id}/sil', fn($p) => Pages::panelPlaylistDelete((int) $p['id']));
        $r->post('/panel/calma-listeleri/{id}/parca', fn($p) => Pages::panelPlaylistAddTrack((int) $p['id']));
        $r->post('/panel/calma-listeleri/{id}/parca-sil', fn($p) => Pages::panelPlaylistRemoveTrack((int) $p['id']));
        $r->get('/panel/istekler', fn() => Pages::panelRequests());
        $r->get('/panel/gecmis', fn() => Pages::panelHistory());
        $r->get('/panel/bildirimler', fn() => Pages::panelNotifications());
        $r->post('/panel/bildirimler/okundu', fn() => Pages::panelNotificationsRead());
        $r->get('/panel/sohbet', fn() => Pages::panelShouts());

        // ---- Yönetim paneli ----
        $r->get('/admin', fn() => Pages::adminDashboard());
        $r->get('/admin/radyo', fn() => Pages::adminRadio());
        $r->get('/admin/parcalar', fn() => Pages::adminTracks());
        $r->get('/admin/parcalar/yeni', fn() => Pages::adminTrackForm(null));
        $r->post('/admin/parcalar/yeni', fn() => Pages::adminTrackCreate());
        $r->get('/admin/parcalar/{id}/duzenle', fn($p) => Pages::adminTrackForm((int) $p['id']));
        $r->post('/admin/parcalar/{id}/duzenle', fn($p) => Pages::adminTrackUpdate((int) $p['id']));
        $r->post('/admin/parcalar/{id}/sil', fn($p) => Pages::adminTrackDelete((int) $p['id']));
        $r->post('/admin/parcalar/{id}/ac-kapa', fn($p) => Pages::adminTrackToggle((int) $p['id']));
        $r->post('/admin/parcalar/ice-aktar', fn() => Pages::adminTracksImport());
        $r->get('/admin/uyeler', fn() => Pages::adminUsers());
        $r->post('/admin/uyeler/{id}/rol', fn($p) => Pages::adminUserRole((int) $p['id']));
        $r->post('/admin/uyeler/{id}/yasakla', fn($p) => Pages::adminUserBan((int) $p['id']));
        $r->post('/admin/uyeler/{id}/sifre', fn($p) => Pages::adminUserPassword((int) $p['id']));
        $r->post('/admin/uyeler/{id}/sil', fn($p) => Pages::adminUserDelete((int) $p['id']));
        $r->get('/admin/istekler', fn() => Pages::adminRequests());
        $r->post('/admin/istekler/{id}/onayla', fn($p) => Pages::adminRequestApprove((int) $p['id']));
        $r->post('/admin/istekler/{id}/reddet', fn($p) => Pages::adminRequestReject((int) $p['id']));
        $r->get('/admin/sohbet', fn() => Pages::adminShoutbox());
        $r->post('/admin/sohbet/{id}/gizle', fn($p) => Pages::adminShoutToggle((int) $p['id']));
        $r->post('/admin/sohbet/{id}/sil', fn($p) => Pages::adminShoutDelete((int) $p['id']));
        $r->get('/admin/haberler', fn() => Pages::adminNews());
        $r->get('/admin/haberler/yeni', fn() => Pages::adminNewsForm(null));
        $r->post('/admin/haberler/yeni', fn() => Pages::adminNewsCreate());
        $r->get('/admin/haberler/{id}/duzenle', fn($p) => Pages::adminNewsForm((int) $p['id']));
        $r->post('/admin/haberler/{id}/duzenle', fn($p) => Pages::adminNewsUpdate((int) $p['id']));
        $r->post('/admin/haberler/{id}/sil', fn($p) => Pages::adminNewsDelete((int) $p['id']));
        $r->post('/admin/haberler/{id}/yorum/{cid}/gizle', fn($p) => Pages::adminCommentToggle((int) $p['cid']));
        $r->post('/admin/haberler/{id}/yorum/{cid}/sil', fn($p) => Pages::adminCommentDelete((int) $p['cid']));
        $r->get('/admin/program', fn() => Pages::adminSchedule());
        $r->post('/admin/program', fn() => Pages::adminScheduleCreate());
        $r->post('/admin/program/{id}/sil', fn($p) => Pages::adminScheduleDelete((int) $p['id']));
        $r->post('/admin/program/{id}/ac-kapa', fn($p) => Pages::adminScheduleToggle((int) $p['id']));
        $r->get('/admin/ayarlar', fn() => Pages::adminSettings());
        $r->post('/admin/ayarlar', fn() => Pages::adminSettingsPost());
        $r->get('/admin/istatistik', fn() => Pages::adminStats());

        // haber yorumu (üye)
        $r->post('/haberler/{id}/yorum', fn($p) => Pages::newsCommentPost((int) $p['id']));
    }
}
