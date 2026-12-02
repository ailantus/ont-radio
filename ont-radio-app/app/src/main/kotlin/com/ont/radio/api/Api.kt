package com.ont.radio.api

import android.content.Context
import android.content.SharedPreferences
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.serializer
import okhttp3.Cookie
import okhttp3.CookieJar
import okhttp3.FormBody
import okhttp3.HttpUrl
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import java.util.concurrent.TimeUnit
import java.net.CookieHandler
import java.net.CookieManager
import java.net.CookiePolicy
import java.net.HttpCookie
import java.net.URI

class Api(context: Context) {
    private val prefs: SharedPreferences = context.applicationContext.getSharedPreferences("ont_radio", Context.MODE_PRIVATE)

    @Volatile var csrf: String? = prefs.getString("csrf", null)
        private set

    @Volatile var user: User? = null
        private set

    @Volatile var isAdmin: Boolean = false
        private set

    @Volatile var isDj: Boolean = false
        private set

    val baseUrl: String
        get() = prefs.getString("base_url", RadioAppDefault.URL) ?: RadioAppDefault.URL

    fun setBaseUrl(url: String) { prefs.edit().putString("base_url", url.trimEnd('/')).apply() }

    // java.net CookieManager -> ExoPlayer da paylaşır (InfinityFree __test vb.)
    private val javaNetCm = CookieManager().apply { setCookiePolicy(CookiePolicy.ACCEPT_ALL) }.also { CookieHandler.setDefault(it) }

    // persistent cookie jar
    private val cookieStore = mutableMapOf<String, MutableList<Cookie>>()
    val cookieJar: CookieJar = object : CookieJar {
        override fun saveFromResponse(url: HttpUrl, cookies: List<Cookie>) {
            val key = url.host
            val list = cookieStore.getOrPut(key) { mutableListOf() }
            cookies.forEach { c -> list.removeAll { it.name == c.name }; list.add(c) }
            // ExoPlayer'a paylaş
            runCatching {
                val uri = URI(url.scheme + "://" + url.host)
                cookies.forEach { c ->
                    javaNetCm.cookieStore.add(uri, HttpCookie(c.name, c.value).apply { path = "/"; domain = url.host })
                }
            }
            // persist session cookie
            cookies.firstOrNull { it.name == "ont_sid" }?.let { prefs.edit().putString("ont_sid", it.value).apply() }
        }
        override fun loadForRequest(url: HttpUrl): List<Cookie> {
            val list = cookieStore[url.host] ?: mutableListOf()
            // restore persisted session
            if (list.none { it.name == "ont_sid" }) {
                prefs.getString("ont_sid", null)?.let { sid ->
                    list.add(Cookie.Builder().name("ont_sid").value(sid).domain(url.host).path("/").build())
                    cookieStore[url.host] = list
                }
            }
            return list
        }
    }

    private val client = OkHttpClient.Builder()
        .cookieJar(cookieJar)
        .addInterceptor(AesChallengeInterceptor(cookieJar))
        .connectTimeout(20, TimeUnit.SECONDS)
        .readTimeout(60, TimeUnit.SECONDS)
        .build()

    private val JSON = "application/json; charset=utf-8".toMediaType()

    private fun rememberAuth(a: AuthResponse) {
        csrf = a.csrf ?: csrf
        prefs.edit().putString("csrf", csrf).apply()
        user = a.user ?: user
        isAdmin = a.isAdmin || a.role == "admin" || user?.role == "admin"
        isDj = a.isDj || a.isAdmin || a.role == "dj" || a.role == "admin" || user?.role == "dj" || user?.role == "admin"
    }

    fun streamUrl(track: Track?): String {
        if (track == null) return ""
        val u = track.streamUrl
        return if (u.isNotEmpty()) u else baseUrl + "/stream?id=" + track.id
    }

    // ---------- HTTP helpers ----------
    private suspend fun get(path: String): String = withContext(Dispatchers.IO) {
        val req = Request.Builder().url(baseUrl + path).header("X-Requested-With", "XMLHttpRequest").build()
        client.newCall(req).execute().use { it.body?.string() ?: "" }
    }

    private suspend fun post(path: String, json: String): String = withContext(Dispatchers.IO) {
        val b = Request.Builder().url(baseUrl + path).header("X-CSRF-Token", csrf ?: "").header("X-Requested-With", "XMLHttpRequest")
        b.post(json.toRequestBody(JSON))
        client.newCall(b.build()).execute().use { it.body?.string() ?: "" }
    }

    private suspend fun postForm(path: String, form: FormBody): String = withContext(Dispatchers.IO) {
        val b = Request.Builder().url(baseUrl + path).header("X-CSRF-Token", csrf ?: "").header("X-Requested-With", "XMLHttpRequest").post(form)
        client.newCall(b.build()).execute().use { it.body?.string() ?: "" }
    }

    private inline fun <reified T> decode(s: String): T = JsonLenient.decodeFromString(serializer<T>(), s)

    /** Ses akışını kendi OkHttp'ımızla (AES+cookie) indir -> geçici dosya. */
    suspend fun downloadStream(url: String, dest: java.io.File): Boolean = withContext(Dispatchers.IO) {
        runCatching {
            val req = Request.Builder().url(url).header("X-Requested-With", "XMLHttpRequest").build()
            client.newCall(req).execute().use { resp ->
                if (!resp.isSuccessful) return@withContext false
                resp.body?.byteStream()?.use { input -> dest.outputStream().use { out -> input.copyTo(out) } }
            }
            dest.length() > 0
        }.getOrDefault(false)
    }

    // ---------- endpoints ----------
    suspend fun refreshCsrf() { runCatching { val r = decode<AuthResponse>(get("/api/auth/me")); csrf = r.csrf; rememberAuth(r) } }

    suspend fun login(login: String, password: String): AuthResponse {
        // önce CSRF
        refreshCsrf()
        val json = """{"login":${q(login)},"password":${q(password)}}"""
        val resp = decode<AuthResponse>(post("/api/auth/login", json))
        if (resp.ok) rememberAuth(resp)
        return resp
    }

    suspend fun register(email: String, username: String, password: String, displayName: String): AuthResponse {
        refreshCsrf()
        val json = """{"email":${q(email)},"username":${q(username)},"password":${q(password)},"display_name":${q(displayName)}}"""
        val resp = decode<AuthResponse>(post("/api/auth/register", json))
        if (resp.ok) rememberAuth(resp)
        return resp
    }

    suspend fun logout() { runCatching { post("/api/auth/logout", "{}") }; user = null; isAdmin = false; isDj = false; csrf = null; prefs.edit().remove("ont_sid").remove("csrf").apply(); cookieStore.clear() }

    suspend fun state(): RadioState { val raw = get("/api/state"); android.util.Log.d("ONT", "state raw: " + raw.take(1200)); return decode(raw) }
    suspend fun listeners(): Long = runCatching { decode<ListenersResp>(get("/api/listeners")).listeners }.getOrDefault(0)
    suspend fun heartbeat(playing: Boolean) { runCatching { post("/api/listen", """{"playing":$playing}""") } }
    suspend fun control(action: String, trackId: Long? = null, position: Double? = null, playing: Boolean? = null): Boolean {
        val sb = StringBuilder("{\"action\":").append(q(action))
        trackId?.let { sb.append(",\"track_id\":").append(it) }
        position?.let { sb.append(",\"position\":").append(it) }
        playing?.let { sb.append(",\"playing\":").append(it) }
        sb.append('}')
        return runCatching { decode<SimpleResp>(post("/api/control", sb.toString())).ok }.getOrDefault(false)
    }

    suspend fun like(trackId: Long, like: Boolean): Boolean = runCatching { decode<SimpleResp>(post("/api/like", """{"track_id":$trackId,"like":$like}""")).ok }.getOrDefault(false)
    suspend fun voteSkip(trackId: Long): Boolean = runCatching { post("/api/vote-skip", """{"track_id":$trackId}"""); true }.getOrDefault(false)
    suspend fun request(trackId: Long?, title: String, artist: String, message: String): Boolean =
        runCatching { decode<SimpleResp>(post("/api/request", buildString { append("{"); trackId?.let { append("\"track_id\":").append(it).append(',') }; append("\"title\":").append(q(title)).append(",\"artist\":").append(q(artist)).append(",\"message\":").append(q(message)).append('}') })).ok }.getOrDefault(false)

    suspend fun shoutbox(since: Long = 0): ShoutboxResp = runCatching { decode<ShoutboxResp>(get("/api/shoutbox?since=$since&limit=100")) }.getOrDefault(ShoutboxResp())
    suspend fun shout(message: String): ShoutboxResp = runCatching { decode<ShoutboxResp>(post("/api/shoutbox", """{"message":${q(message)}}""")) }.getOrDefault(ShoutboxResp())

    suspend fun favorites(): List<Favorite> = runCatching { decode<FavoritesResp>(get("/api/me/favorites")).favorites }.getOrDefault(emptyList())
    suspend fun notifications(): NotificationsResp = runCatching { decode<NotificationsResp>(get("/api/me/notifications")) }.getOrDefault(NotificationsResp())
    suspend fun myRequests(): List<SongRequest> = runCatching { decode<RequestsResp>(get("/api/me/requests")).requests }.getOrDefault(emptyList())
    suspend fun updateProfile(displayName: String, bio: String, email: String): Boolean = runCatching { decode<SimpleResp>(post("/api/me/profile", """{"display_name":${q(displayName)},"bio":${q(bio)},"email":${q(email)}}""")).ok }.getOrDefault(false)
    suspend fun changePassword(current: String, newPw: String): Boolean = runCatching { decode<SimpleResp>(post("/api/me/password", """{"current":${q(current)},"new":${q(newPw)}}""")).ok }.getOrDefault(false)

    // ---------- admin ----------
    suspend fun adminStats(): AdminStats = runCatching { decode<StatsResp>(get("/api/admin/stats")).stats }.getOrDefault(AdminStats())
    suspend fun adminTracks(): List<AdminTrack> = runCatching { decode<AdminTracksResp>(get("/api/admin/tracks")).tracks }.getOrDefault(emptyList())
    suspend fun adminTrackDelete(id: Long): Boolean = runCatching { post("/api/admin/tracks/$id/delete", "{}"); true }.getOrDefault(false)
    suspend fun adminTrackToggle(id: Long): Boolean = runCatching { post("/api/admin/tracks/$id/toggle", "{}"); true }.getOrDefault(false)
    suspend fun adminAddTrack(title: String, artist: String, source: String, sourceId: String, duration: Double): Boolean =
        runCatching { post("/api/admin/tracks", """{"title":${q(title)},"artist":${q(artist)},"source":${q(source)},"source_id":${q(sourceId)},"duration":$duration,"enabled":1}"""); true }.getOrDefault(false)
    suspend fun adminRequests(): List<SongRequest> = runCatching { decode<RequestsResp>(get("/api/admin/requests")).requests }.getOrDefault(emptyList())
    suspend fun adminApproveRequest(id: Long): Boolean = runCatching { post("/api/admin/requests/$id/approve", "{}"); true }.getOrDefault(false)
    suspend fun adminRejectRequest(id: Long): Boolean = runCatching { post("/api/admin/requests/$id/reject", "{}"); true }.getOrDefault(false)
    suspend fun adminShouts(): List<Shout> = runCatching { decode<ShoutboxResp>(get("/api/admin/shouts")).shouts }.getOrDefault(emptyList())
    suspend fun adminShoutHide(id: Long): Boolean = runCatching { post("/api/admin/shouts/$id/hide", "{}"); true }.getOrDefault(false)
    suspend fun adminShoutDelete(id: Long): Boolean = runCatching { post("/api/admin/shouts/$id/delete", "{}"); true }.getOrDefault(false)
    suspend fun adminUsers(): List<AdminUser> = runCatching { decode<UsersResp>(get("/api/admin/users")).users }.getOrDefault(emptyList())
    suspend fun adminSetRole(id: Long, role: String): Boolean = runCatching { post("/api/admin/users/$id/role", """{"role":${q(role)}}"""); true }.getOrDefault(false)
    suspend fun adminBan(id: Long): Boolean = runCatching { post("/api/admin/users/$id/ban", "{}"); true }.getOrDefault(false)
    suspend fun adminDeleteUser(id: Long): Boolean = runCatching { post("/api/admin/users/$id/delete", "{}"); true }.getOrDefault(false)
    suspend fun adminSettings(): Map<String, String> = runCatching { decode<SettingsResp>(get("/api/admin/settings")).settings }.getOrDefault(emptyMap())
    suspend fun adminSaveSettings(settings: Map<String, String>): Boolean = runCatching {
        val json = settings.entries.joinToString(",", "{", "}") { "${q(it.key)}:${q(it.value)}" }
        decode<SettingsResp>(post("/api/admin/settings", json)); true
    }.getOrDefault(false)

    private fun q(s: String): String = buildString {
        append('"'); s.forEach { c -> when (c) { '"' -> append("\\\""); '\\' -> append("\\\\"); '\n' -> append("\\n"); '\r' -> append("\\r"); '\t' -> append("\\t"); else -> append(c) } }; append('"')
    }
}

object RadioAppDefault { const val URL = com.ont.radio.RadioApp.DEFAULT_BASE_URL }
