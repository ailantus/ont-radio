package com.ont.radio.ui

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.ont.radio.RadioViewModel
import com.ont.radio.api.*
import kotlinx.coroutines.launch

@Composable fun AdminScreen(vm: RadioViewModel) {
    val scope = rememberCoroutineScope()
    var section by remember { mutableStateOf(if (vm.isAdmin) "stats" else "radio") }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp)) {
        Text("🎚️ Yönetim", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(12.dp))

        // Radyo kontrolü (DJ + admin)
        Card(Modifier.fillMaxWidth()) { Column(Modifier.padding(14.dp)) {
            Text("Radyo Kontrolü", fontWeight = FontWeight.Bold); Spacer(Modifier.height(8.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                Button(onClick = { vm.control("toggle") }) { Text("⏯") }
                OutlinedButton(onClick = { vm.control("prev") }) { Text("⏮") }
                OutlinedButton(onClick = { vm.control("next") }) { Text("⏭") }
                OutlinedButton(onClick = { vm.control("shuffle") }) { Text("🔀") }
            }
            val cur = vm.controller.state.collectAsState().value.current
            cur?.let { Spacer(Modifier.height(8.dp)); Text("${it.artist} — ${it.title}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) }
        } }
        Spacer(Modifier.height(12.dp))

        if (vm.isAdmin) {
            ScrollableTabRow(selectedTabIndex = listOf("stats","tracks","requests","shouts","users","settings").indexOf(section), edgePadding = 0.dp) {
                listOf("stats" to "İstat.", "tracks" to "Parçalar", "requests" to "İstek", "shouts" to "Sohbet", "users" to "Üye", "settings" to "Ayar").forEach { (k, v) ->
                    Tab(selected = section == k, onClick = { section = k }, text = { Text(v) })
                }
            }
            Spacer(Modifier.height(12.dp))
            when (section) {
                "stats" -> StatsSection(vm, scope)
                "tracks" -> TracksSection(vm, scope)
                "requests" -> RequestsSection(vm, scope)
                "shouts" -> ShoutsSection(vm, scope)
                "users" -> UsersSection(vm, scope)
                "settings" -> SettingsSection(vm, scope)
            }
        }
        Spacer(Modifier.height(24.dp))
    }
}

@Composable private fun StatsSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var stats by remember { mutableStateOf(AdminStats()) }
    LaunchedEffect(Unit) { stats = vm.api.adminStats() }
    val items = listOf("Üye" to stats.users, "Parça" to stats.tracks, "Dinleyen" to stats.listeners, "Toplam dinleme" to stats.plays, "Sohbet" to stats.shouts, "Bekleyen istek" to stats.requestsPending, "Haber" to stats.news)
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        items.chunked(2).forEach { row -> Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            row.forEach { (label, value) -> Card(Modifier.weight(1f)) { Column(Modifier.padding(12.dp)) { Text("$value", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary); Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) } } }
        } }
    }
}

@Composable private fun TracksSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var tracks by remember { mutableStateOf<List<AdminTrack>>(emptyList()) }
    var reload by remember { mutableStateOf(0) }
    LaunchedEffect(reload) { tracks = vm.api.adminTracks() }
    // yeni parça
    var title by remember { mutableStateOf("") }; var artist by remember { mutableStateOf("") }; var source by remember { mutableStateOf("url") }; var sourceId by remember { mutableStateOf("") }
    Card(Modifier.fillMaxWidth().padding(bottom = 10.dp)) { Column(Modifier.padding(12.dp)) {
        Text("Yeni parça", fontWeight = FontWeight.Bold); Spacer(Modifier.height(6.dp))
        OutlinedTextField(title, { title = it }, Modifier.fillMaxWidth(), label = { Text("Başlık") }, singleLine = true); Spacer(Modifier.height(6.dp))
        OutlinedTextField(artist, { artist = it }, Modifier.fillMaxWidth(), label = { Text("Sanatçı") }, singleLine = true); Spacer(Modifier.height(6.dp))
        OutlinedTextField(sourceId, { sourceId = it }, Modifier.fillMaxWidth(), label = { Text(if (source == "telegram") "Telegram file_id" else "Ses URL") }, singleLine = true); Spacer(Modifier.height(6.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) { listOf("url","telegram").forEach { s0 -> FilterChip(selected = source == s0, onClick = { source = s0 }, label = { Text(s0) }) } }
        Spacer(Modifier.height(6.dp)); Button(enabled = title.isNotBlank() && sourceId.isNotBlank(), onClick = { scope.launch { vm.api.adminAddTrack(title, artist, source, sourceId, 0.0); title=""; artist=""; sourceId=""; reload++ } }) { Text("Ekle") }
    } }
    tracks.forEach { t -> Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Row(Modifier.padding(10.dp), verticalAlignment = androidx.compose.ui.Alignment.CenterVertically) {
        Column(Modifier.weight(1f)) { Text(t.title, fontWeight = FontWeight.Bold, maxLines = 1); Text("${t.artist} · ${t.source} · ${t.plays} dinleme" + (if (t.enabled == 0) " · kapalı" else ""), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1) }
        TextButton(onClick = { scope.launch { vm.api.adminTrackToggle(t.id); reload++ } }) { Text(if (t.enabled == 1) "Kapat" else "Aç") }
        TextButton(onClick = { scope.launch { vm.api.adminTrackDelete(t.id); reload++ } }) { Text("Sil", color = MaterialTheme.colorScheme.error) }
    } } }
}

@Composable private fun RequestsSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var reqs by remember { mutableStateOf<List<SongRequest>>(emptyList()) }; var reload by remember { mutableStateOf(0) }
    LaunchedEffect(reload) { reqs = vm.api.adminRequests() }
    if (reqs.isEmpty()) Text("İstek yok.", color = MaterialTheme.colorScheme.onSurfaceVariant)
    reqs.forEach { r -> Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) {
        Text(r.trackTitle ?: r.title, fontWeight = FontWeight.Bold); Text("${r.trackArtist ?: r.artist}" + (r.username?.let { " · @$it" } ?: "") + " · ${r.status}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        if (r.status == "pending") Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) { TextButton(onClick = { scope.launch { vm.api.adminApproveRequest(r.id); reload++ } }) { Text("Onayla & sıraya al") }; TextButton(onClick = { scope.launch { vm.api.adminRejectRequest(r.id); reload++ } }) { Text("Reddet") } }
    } } }
}

@Composable private fun ShoutsSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var shouts by remember { mutableStateOf<List<Shout>>(emptyList()) }; var reload by remember { mutableStateOf(0) }
    LaunchedEffect(reload) { shouts = vm.api.adminShouts() }
    if (shouts.isEmpty()) Text("Mesaj yok.", color = MaterialTheme.colorScheme.onSurfaceVariant)
    shouts.forEach { s0 -> Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) {
        Text((s0.username ?: "?") + ": " + s0.message, style = MaterialTheme.typography.bodySmall); Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) { TextButton(onClick = { scope.launch { vm.api.adminShoutHide(s0.id); reload++ } }) { Text(if (s0.hidden == 1) "Göster" else "Gizle") }; TextButton(onClick = { scope.launch { vm.api.adminShoutDelete(s0.id); reload++ } }) { Text("Sil", color = MaterialTheme.colorScheme.error) } }
    } } }
}

@Composable private fun UsersSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var users by remember { mutableStateOf<List<AdminUser>>(emptyList()) }; var reload by remember { mutableStateOf(0) }
    LaunchedEffect(reload) { users = vm.api.adminUsers() }
    users.forEach { u -> Card(Modifier.fillMaxWidth().padding(vertical = 3.dp)) { Column(Modifier.padding(10.dp)) {
        Text("@${u.username}" + (if (u.banned == 1) " · yasaklı" else ""), fontWeight = FontWeight.Bold); Text("${u.displayName} · ${u.email ?: ""} · ${u.role}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
            listOf("user","dj","admin").forEach { role -> FilterChip(selected = u.role == role, onClick = { scope.launch { vm.api.adminSetRole(u.id, role); reload++ } }, label = { Text(role) }) }
            TextButton(onClick = { scope.launch { vm.api.adminBan(u.id); reload++ } }) { Text(if (u.banned == 1) "Yasağı kaldır" else "Yasakla") }
            TextButton(onClick = { scope.launch { vm.api.adminDeleteUser(u.id); reload++ } }) { Text("Sil", color = MaterialTheme.colorScheme.error) }
        }
    } } }
}

@Composable private fun SettingsSection(vm: RadioViewModel, scope: kotlinx.coroutines.CoroutineScope) {
    var settings by remember { mutableStateOf<Map<String, String>>(emptyMap()) }
    LaunchedEffect(Unit) { settings = vm.api.adminSettings() }
    val editable = listOf("station_name","tagline","description","accent_color","contact_email","announcement","stream_url","footer_text","timezone")
    val bools = listOf("registration_open","shoutbox_enabled","requests_enabled","vote_to_skip")
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        editable.forEach { key -> OutlinedTextField(value = settings[key] ?: "", onValueChange = { settings = settings + (key to it) }, modifier = Modifier.fillMaxWidth(), label = { Text(key) }, singleLine = true) }
        bools.forEach { key -> Row(verticalAlignment = androidx.compose.ui.Alignment.CenterVertically) { Switch(checked = settings[key] == "1", onCheckedChange = { settings = settings + (key to if (it) "1" else "0") }); Spacer(Modifier.width(8.dp)); Text(key) } }
        Button(onClick = { scope.launch { vm.api.adminSaveSettings(settings); settings = vm.api.adminSettings() } }) { Text("Kaydet") }
    }
}
