package com.ont.radio.ui

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import kotlinx.coroutines.launch
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.ont.radio.RadioViewModel

@Composable fun MemberScreen(vm: RadioViewModel) {
    val user = vm.user
    if (user == null) AuthSection(vm) else MemberPanel(vm)
}

@Composable private fun AuthSection(vm: RadioViewModel) {
    var registerMode by remember { mutableStateOf(false) }
    var login by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var username by remember { mutableStateOf("") }
    var displayName by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }
    var busy by remember { mutableStateOf(false) }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp)) {
        Text(if (registerMode) "📝 Üye Ol" else "🔑 Giriş Yap", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(12.dp))
        if (registerMode) {
            OutlinedTextField(email, { email = it }, Modifier.fillMaxWidth(), label = { Text("E-posta") }, singleLine = true)
            Spacer(Modifier.height(8.dp)); OutlinedTextField(username, { username = it }, Modifier.fillMaxWidth(), label = { Text("Kullanıcı adı") }, singleLine = true)
            Spacer(Modifier.height(8.dp)); OutlinedTextField(displayName, { displayName = it }, Modifier.fillMaxWidth(), label = { Text("Görünen ad") }, singleLine = true)
        } else {
            OutlinedTextField(login, { login = it }, Modifier.fillMaxWidth(), label = { Text("E-posta / kullanıcı adı") }, singleLine = true)
        }
        Spacer(Modifier.height(8.dp)); OutlinedTextField(password, { password = it }, Modifier.fillMaxWidth(), label = { Text("Şifre") }, singleLine = true, visualTransformation = androidx.compose.ui.text.input.PasswordVisualTransformation())
        error?.let { Spacer(Modifier.height(8.dp)); Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
        Spacer(Modifier.height(14.dp))
        Button(enabled = !busy, modifier = Modifier.fillMaxWidth(), onClick = {
            busy = true; error = null
            val done: (Boolean, String?) -> Unit = { ok, err -> busy = false; if (!ok) error = err }
            if (registerMode) vm.register(email, username, password, displayName, done) else vm.login(login, password, done)
        }) { Text(if (registerMode) "Üye Ol" else "Giriş Yap") }
        Spacer(Modifier.height(8.dp))
        TextButton(onClick = { registerMode = !registerMode; error = null }) { Text(if (registerMode) "Zaten üye misin? Giriş yap" else "Hesabın yok mu? Üye ol") }
    }
}

@Composable private fun MemberPanel(vm: RadioViewModel) {
    val user = vm.user!!
    val scope = rememberCoroutineScope()
    var displayName by remember { mutableStateOf(user.displayName) }
    var bio by remember { mutableStateOf(user.bio ?: "") }
    var email by remember { mutableStateOf(user.email ?: "") }
    var current by remember { mutableStateOf("") }
    var newPw by remember { mutableStateOf("") }
    var msg by remember { mutableStateOf<String?>(null) }
    var favorites by remember { mutableStateOf<List<com.ont.radio.api.Favorite>>(emptyList()) }
    var requests by remember { mutableStateOf<List<com.ont.radio.api.SongRequest>>(emptyList()) }
    var notifications by remember { mutableStateOf<List<com.ont.radio.api.Notification>>(emptyList()) }
    var unread by remember { mutableStateOf(0L) }
    var section by remember { mutableStateOf("profil") }

    LaunchedEffect(Unit) {
        favorites = vm.api.favorites(); requests = vm.api.myRequests(); val n = vm.api.notifications(); notifications = n.notifications; unread = n.unread
    }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp)) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
            Column { Text(user.displayName.ifEmpty { user.username }, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium); Text("@${user.username} · ${user.role}", color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall) }
            OutlinedButton(onClick = { vm.logout() }) { Text("Çıkış") }
        }
        Spacer(Modifier.height(12.dp))
        ScrollableTabRow(selectedTabIndex = listOf("profil","favoriler","istekler","bildirimler","sifre").indexOf(section), edgePadding = 0.dp) {
            listOf("profil" to "Profil", "favoriler" to "Favoriler", "istekler" to "İstekler", "bildirimler" to "Bildirim", "sifre" to "Şifre").forEach { (k, v) ->
                Tab(selected = section == k, onClick = { section = k }, text = { Text(v) })
            }
        }
        Spacer(Modifier.height(12.dp))
        msg?.let { Text(it, color = MaterialTheme.colorScheme.primary, style = MaterialTheme.typography.bodySmall); Spacer(Modifier.height(8.dp)) }

        when (section) {
            "profil" -> {
                OutlinedTextField(displayName, { displayName = it }, Modifier.fillMaxWidth(), label = { Text("Görünen ad") })
                Spacer(Modifier.height(8.dp)); OutlinedTextField(email, { email = it }, Modifier.fillMaxWidth(), label = { Text("E-posta") })
                Spacer(Modifier.height(8.dp)); OutlinedTextField(bio, { bio = it }, Modifier.fillMaxWidth(), label = { Text("Bio") }, minLines = 2)
                Spacer(Modifier.height(10.dp)); Button(onClick = { vm.api.let { a -> scope.launch { val ok = a.updateProfile(displayName, bio, email); msg = if (ok) "Kaydedildi" else "Hata" } } }) { Text("Kaydet") }
            }
            "favoriler" -> {
                if (favorites.isEmpty()) Text("Henüz favori yok.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                favorites.forEach { Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) { Text(it.title, fontWeight = FontWeight.Bold); Text(it.artist, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) } } }
            }
            "istekler" -> {
                // şarkı isteği + liste
                SongRequestSection(vm)
                Spacer(Modifier.height(12.dp)); Text("İsteklerim", fontWeight = FontWeight.Bold)
                if (requests.isEmpty()) Text("İstek yok.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                requests.forEach { r -> Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) { Text(r.trackTitle ?: r.title, fontWeight = FontWeight.Bold); Text("${r.trackArtist ?: r.artist} · ${r.status}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) } } }
            }
            "bildirimler" -> {
                Text("$unread okunmamış", color = MaterialTheme.colorScheme.onSurfaceVariant); Spacer(Modifier.height(8.dp))
                if (notifications.isEmpty()) Text("Bildirim yok.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                notifications.forEach { Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) { Text(it.message); Text(it.type, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) } } }
            }
            "sifre" -> {
                OutlinedTextField(current, { current = it }, Modifier.fillMaxWidth(), label = { Text("Mevcut şifre") }, visualTransformation = androidx.compose.ui.text.input.PasswordVisualTransformation())
                Spacer(Modifier.height(8.dp)); OutlinedTextField(newPw, { newPw = it }, Modifier.fillMaxWidth(), label = { Text("Yeni şifre (en az 8)") }, visualTransformation = androidx.compose.ui.text.input.PasswordVisualTransformation())
                Spacer(Modifier.height(10.dp)); Button(enabled = current.isNotEmpty() && newPw.length >= 8, onClick = { scope.launch { val ok = vm.api.changePassword(current, newPw); msg = if (ok) "Şifre değişti" else "Hata" } }) { Text("Şifreyi Değiştir") }
            }
        }
        Spacer(Modifier.height(24.dp))
    }
}

@Composable fun SongRequestSection(vm: RadioViewModel) {
    var title by remember { mutableStateOf("") }; var artist by remember { mutableStateOf("") }; var message by remember { mutableStateOf("") }; var result by remember { mutableStateOf<String?>(null) }
    Card(Modifier.fillMaxWidth()) { Column(Modifier.padding(12.dp)) {
        Text("🎤 Şarkı İsteği", fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(8.dp)); OutlinedTextField(title, { title = it }, Modifier.fillMaxWidth(), label = { Text("Parça adı") })
        Spacer(Modifier.height(8.dp)); OutlinedTextField(artist, { artist = it }, Modifier.fillMaxWidth(), label = { Text("Sanatçı") })
        Spacer(Modifier.height(8.dp)); OutlinedTextField(message, { message = it }, Modifier.fillMaxWidth(), label = { Text("Not (opsiyonel)") })
        result?.let { Spacer(Modifier.height(6.dp)); Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary) }
        Spacer(Modifier.height(8.dp)); Button(enabled = title.isNotBlank(), onClick = { vm.makeRequest(null, title, artist, message) { ok -> result = if (ok) "Gönderildi" else "Hata"; if (ok) { title=""; artist=""; message="" } } }) { Text("İstek Gönder") }
    } }
}
