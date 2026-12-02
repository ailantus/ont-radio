package com.ont.radio

import android.app.Application
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.ont.radio.api.Api
import com.ont.radio.api.Shout
import com.ont.radio.api.SongRequest
import com.ont.radio.api.User
import com.ont.radio.player.RadioController
import kotlinx.coroutines.launch

class RadioViewModel(app: Application) : AndroidViewModel(app) {
    val api: Api = (app as RadioApp).api
    val controller = RadioController(app, api, viewModelScope)

    var user by mutableStateOf<User?>(null); private set
    var isAdmin by mutableStateOf(false); private set
    var isDj by mutableStateOf(false); private set
    var shouts by mutableStateOf<List<Shout>>(emptyList()); private set
    var listeners by mutableStateOf(0L); private set

    init {
        controller.start()
        viewModelScope.launch { controller.listeners.collect { listeners = it } }
        restoreSession()
        refreshShouts()
    }

    fun restoreSession() = viewModelScope.launch {
        runCatching { api.refreshCsrf(); user = api.user; isAdmin = api.isAdmin; isDj = api.isDj }
    }

    fun refreshShouts() = viewModelScope.launch { shouts = api.shoutbox().shouts.reversed() }

    fun control(action: String, trackId: Long? = null, position: Double? = null, playing: Boolean? = null) =
        viewModelScope.launch { api.control(action, trackId, position, playing) }

    fun shout(message: String, onDone: (Boolean) -> Unit) = viewModelScope.launch {
        val ok = api.shout(message).ok; if (ok) refreshShouts(); onDone(ok)
    }

    fun makeRequest(trackId: Long?, title: String, artist: String, message: String, onDone: (Boolean) -> Unit) =
        viewModelScope.launch { onDone(api.request(trackId, title, artist, message)) }

    fun like(trackId: Long, like: Boolean) = viewModelScope.launch { api.like(trackId, like) }
    fun voteSkip(trackId: Long) = viewModelScope.launch { api.voteSkip(trackId) }

    fun login(login: String, password: String, onDone: (Boolean, String?) -> Unit) = viewModelScope.launch {
        val r = api.login(login, password)
        if (r.ok) { user = api.user; isAdmin = api.isAdmin; isDj = api.isDj; onDone(true, null) } else onDone(false, r.error ?: "Giriş başarısız")
    }

    fun register(email: String, username: String, password: String, displayName: String, onDone: (Boolean, String?) -> Unit) = viewModelScope.launch {
        val r = api.register(email, username, password, displayName)
        if (r.ok) { user = api.user; isAdmin = api.isAdmin; isDj = api.isDj; onDone(true, null) } else onDone(false, r.error ?: "Kayıt başarısız")
    }

    fun logout() = viewModelScope.launch { api.logout(); user = null; isAdmin = false; isDj = false }

    fun setBaseUrl(url: String) { api.setBaseUrl(url); restoreSession() }

    override fun onCleared() { controller.release(); super.onCleared() }
}

@Suppress("unused") fun List<SongRequest>.pending() = filter { it.status == "pending" }
