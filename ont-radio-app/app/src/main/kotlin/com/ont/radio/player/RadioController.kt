package com.ont.radio.player

import android.content.Context
import androidx.media3.common.AudioAttributes
import androidx.media3.common.C
import androidx.media3.common.MediaItem
import androidx.media3.common.Player
import androidx.media3.exoplayer.ExoPlayer
import com.ont.radio.api.Api
import com.ont.radio.api.RadioState
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlin.math.abs

/** Senkron radyo oynatıcı. Sunucu durumunu takip eder, ExoPlayer'ı senkronlar. */
class RadioController(private val context: Context, private val api: Api, private val scope: CoroutineScope) {
    val player: ExoPlayer = ExoPlayer.Builder(context.applicationContext)
        .setAudioAttributes(AudioAttributes.Builder().setUsage(C.USAGE_MEDIA).setContentType(C.AUDIO_CONTENT_TYPE_MUSIC).build(), true)
        .setHandleAudioBecomingNoisy(true)
        .build()

    private val _state = MutableStateFlow(RadioState())
    val state: StateFlow<RadioState> = _state

    private val _listeners = MutableStateFlow(0L)
    val listeners: StateFlow<Long> = _listeners

    private val _isPlaying = MutableStateFlow(false)
    val isPlaying: StateFlow<Boolean> = _isPlaying

    private var currentUrl: String? = null
    private var serverOffset = 0.0
    private var pollJob: Job? = null
    private var heartbeatJob: Job? = null

    init {
        player.addListener(object : Player.Listener {
            override fun onIsPlayingChanged(isPlaying: Boolean) { _isPlaying.value = isPlaying }
        })
        player.volume = 0.9f
    }

    fun start() {
        pollJob?.cancel(); heartbeatJob?.cancel()
        pollJob = scope.launch(Dispatchers.IO) {
            while (isActive) {
                runCatching { applyState(api.state()) }.onFailure { android.util.Log.e("ONT", "poll failed: " + it.javaClass.simpleName + ": " + it.message) }
                delay(3000)
            }
        }
        heartbeatJob = scope.launch(Dispatchers.Main) {
            while (isActive) { api.heartbeat(player.isPlaying); delay(10000) }
        }
    }

    fun stop() { pollJob?.cancel(); heartbeatJob?.cancel() }

    private fun serverNow(): Double = (System.currentTimeMillis() / 1000.0) + serverOffset

    private fun applyState(st: RadioState) {
        android.util.Log.d("ONT", "state ok=" + st.ok + " tracks=" + st.tracks.size + " current=" + (st.current?.title ?: "null") + " track_id=" + st.trackId)
        if (st.serverTime > 0) serverOffset = st.serverTime - (System.currentTimeMillis() / 1000.0)
        _state.value = st
        _listeners.value = st.listeners

        val track = st.current ?: return
        val url = api.streamUrl(track)
        val target = effectivePosition(st)
        val trackChanged = url != currentUrl

        scope.launch {
            if (trackChanged) {
                currentUrl = url
                val tmp = java.io.File(context.cacheDir, "ont-stream-" + st.trackId + ".bin")
                val ok = api.downloadStream(url, tmp)
                if (ok) {
                    val playUri = android.net.Uri.fromFile(tmp)
                    scope.launch(Dispatchers.Main) {
                        player.setMediaItem(MediaItem.fromUri(playUri))
                        player.prepare()
                        seekSafe(target)
                        player.playWhenReady = st.playing
                        if (st.playing) player.play()
                    }
                } else {
                    android.util.Log.w("ONT", "stream download failed for " + url)
                    // son çare: doğrudan URL dene
                    scope.launch(Dispatchers.Main) {
                        player.setMediaItem(MediaItem.fromUri(url)); player.prepare(); player.playWhenReady = st.playing
                    }
                }
            }
            scope.launch(Dispatchers.Main) {
                // ExoPlayer YALNIZCA main thread'de
                if (!trackChanged && abs(player.currentPosition / 1000.0 - target) > 1.5) seekSafe(target)
                player.playWhenReady = st.playing
                if (st.playing && !player.isPlaying) player.play() else if (!st.playing && player.isPlaying) player.pause()
            }
        }
    }

    private fun seekSafe(seconds: Double) { runCatching { player.seekTo((seconds * 1000).toLong().coerceAtLeast(0)) } }

    fun effectivePosition(st: RadioState): Double {
        var pos = st.position
        if (st.playing) pos += maxOf(0.0, serverNow() - st.updatedAt)
        val dur = st.current?.duration ?: 0.0
        if (dur > 0 && pos >= dur) pos = dur - 0.05
        return maxOf(0.0, pos)
    }

    // kullanıcı oynat/duraklat (yerel + sunucu için DJ/admin çağırır)
    fun toggleLocal() { if (player.isPlaying) player.pause() else player.play() }

    fun release() { stop(); player.release() }

    companion object
}
