package com.ont.radio.api

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json

val JsonLenient = Json { ignoreUnknownKeys = true; isLenient = true; coerceInputValues = true; explicitNulls = false }

@Serializable data class User(
    val id: Long = 0,
    val username: String = "",
    @SerialName("display_name") val displayName: String = "",
    val role: String = "user",
    val avatar: String? = null,
    val bio: String? = null,
    val email: String? = null,
)

@Serializable data class AuthResponse(
    val ok: Boolean = false,
    val user: User? = null,
    val csrf: String? = null,
    val role: String? = null,
    @SerialName("is_admin") val isAdmin: Boolean = false,
    @SerialName("is_dj") val isDj: Boolean = false,
    val error: String? = null,
)

@Serializable data class Track(
    val id: Long = 0,
    @SerialName("file_id") val fileId: String = "",
    val source: String = "telegram",
    @SerialName("source_id") val sourceId: String = "",
    val title: String = "",
    val artist: String = "",
    val album: String? = null,
    val genre: String? = null,
    val duration: Double = 0.0,
    val cover: String = "",
    @SerialName("cover_url") val coverUrl: String? = null,
    val plays: Long = 0,
    val likes: Long = 0,
    @SerialName("stream_url") val streamUrl: String = "",
)

@Serializable data class RadioState(
    val ok: Boolean = false,
    val playing: Boolean = false,
    @SerialName("track_id") val trackId: Long = 0,
    val position: Double = 0.0,
    @SerialName("updated_at") val updatedAt: Double = 0.0,
    val order: List<Long> = emptyList(),
    val current: Track? = null,
    val tracks: List<Track> = emptyList(),
    val listeners: Long = 0,
    @SerialName("server_time") val serverTime: Double = 0.0,
)

@Serializable data class SimpleResp(val ok: Boolean = false, val error: String? = null, val id: Long? = null)

@Serializable data class Shout(
    val id: Long = 0,
    @SerialName("user_id") val userId: Long? = null,
    val message: String = "",
    @SerialName("created_at") val createdAt: Long = 0,
    val hidden: Int = 0,
    val username: String? = null,
    @SerialName("display_name") val displayName: String? = null,
    @SerialName("avatar_path") val avatarPath: String? = null,
    val role: String? = null,
)
@Serializable data class ShoutboxResp(val ok: Boolean = false, val shouts: List<Shout> = emptyList(), val enabled: Boolean = true, val shout: Shout? = null)

@Serializable data class SongRequest(
    val id: Long = 0,
    @SerialName("user_id") val userId: Long? = null,
    @SerialName("track_id") val trackId: Long? = null,
    val title: String = "",
    val artist: String = "",
    val message: String? = null,
    val status: String = "pending",
    @SerialName("admin_note") val adminNote: String? = null,
    @SerialName("created_at") val createdAt: Long = 0,
    val username: String? = null,
    @SerialName("track_title") val trackTitle: String? = null,
    @SerialName("track_artist") val trackArtist: String? = null,
)
@Serializable data class RequestsResp(val ok: Boolean = false, val requests: List<SongRequest> = emptyList(), val queue: List<SongRequest> = emptyList())

@Serializable data class Favorite(val id: Long = 0, val title: String = "", val artist: String = "")
@Serializable data class FavoritesResp(val ok: Boolean = false, val favorites: List<Favorite> = emptyList())

@Serializable data class Notification(val id: Long = 0, val type: String = "", val message: String = "", val link: String? = null, @SerialName("is_read") val isRead: Int = 0, @SerialName("created_at") val createdAt: Long = 0)
@Serializable data class NotificationsResp(val ok: Boolean = false, val notifications: List<Notification> = emptyList(), val unread: Long = 0)

@Serializable data class AdminUser(val id: Long = 0, val email: String? = null, val username: String = "", @SerialName("display_name") val displayName: String = "", val role: String = "user", val banned: Int = 0, @SerialName("listening_seconds") val listeningSeconds: Long = 0)
@Serializable data class UsersResp(val ok: Boolean = false, val users: List<AdminUser> = emptyList())

@Serializable data class AdminTrack(val id: Long = 0, val source: String = "telegram", @SerialName("source_id") val sourceId: String = "", val title: String = "", val artist: String = "", val album: String? = null, val genre: String? = null, val duration: Double = 0.0, val enabled: Int = 1, val plays: Long = 0)
@Serializable data class AdminTracksResp(val ok: Boolean = false, val tracks: List<AdminTrack> = emptyList())

@Serializable data class AdminStats(val users: Long = 0, val tracks: Long = 0, @SerialName("tracks_total") val tracksTotal: Long = 0, val shouts: Long = 0, @SerialName("requests_pending") val requestsPending: Long = 0, val news: Long = 0, val plays: Long = 0, val listeners: Long = 0)
@Serializable data class StatsResp(val ok: Boolean = false, val stats: AdminStats = AdminStats())

@Serializable data class SettingsResp(val ok: Boolean = false, val settings: Map<String, String> = emptyMap())

@Serializable data class ListenersResp(val ok: Boolean = false, val listeners: Long = 0)
