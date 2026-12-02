package com.ont.radio.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.ont.radio.RadioViewModel

@Composable fun RadioScreen(vm: RadioViewModel) {
    val state by vm.controller.state.collectAsState()
    val isPlaying by vm.controller.isPlaying.collectAsState()
    val track = state.current
    val dj = vm.isAdmin || vm.isDj

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text("ONT RADIO", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
        Text(if (state.playing) "🎵 Canlı yayın" else "⏸ Duraklatıldı", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.height(14.dp))

        // kapak
        Box(Modifier.size(240.dp).clip(RoundedCornerShape(18.dp)).background(MaterialTheme.colorScheme.surfaceVariant), contentAlignment = Alignment.Center) {
            Icon(Icons.Filled.MusicNote, null, modifier = Modifier.size(90.dp), tint = MaterialTheme.colorScheme.primary.copy(alpha = 0.4f))
        }
        Spacer(Modifier.height(16.dp))
        Text(track?.title ?: "Yayında parça yok", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, maxLines = 2, modifier = Modifier.padding(horizontal = 8.dp))
        Text(track?.artist ?: "", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.height(6.dp))
        Text("🎧 ${vm.listeners} dinleyici", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.height(18.dp))

        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            if (dj) IconButton(onClick = { vm.control("prev") }, modifier = Modifier.size(48.dp)) { Icon(Icons.Filled.SkipPrevious, null, Modifier.size(30.dp)) }
            FilledIconButton(onClick = { vm.controller.toggleLocal() }, modifier = Modifier.size(72.dp)) { Icon(if (isPlaying) Icons.Filled.Pause else Icons.Filled.PlayArrow, null, Modifier.size(40.dp)) }
            if (dj) IconButton(onClick = { vm.control("next") }, modifier = Modifier.size(48.dp)) { Icon(Icons.Filled.SkipNext, null, Modifier.size(30.dp)) }
        }
        Spacer(Modifier.height(8.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            if (track != null) {
                AssistChip(onClick = { vm.like(track.id, true) }, label = { Text("♡ ${track.likes}") }, leadingIcon = { Icon(Icons.Filled.FavoriteBorder, null) })
                if (vm.user != null) AssistChip(onClick = { vm.voteSkip(track.id) }, label = { Text("Oyla atla") }, leadingIcon = { Icon(Icons.Filled.ThumbUp, null) })
                if (vm.user != null) AssistChip(onClick = { vm.makeRequest(track.id, track.title, track.artist, "", {}) }, label = { Text("İstek") }, leadingIcon = { Icon(Icons.Filled.Campaign, null) })
            }
            if (dj) AssistChip(onClick = { vm.control("shuffle") }, label = { Text("Karıştır") }, leadingIcon = { Icon(Icons.Filled.Shuffle, null) })
        }

        Spacer(Modifier.height(20.dp))
        // shoutbox
        Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(14.dp)) {
                Text("💬 Sohbet", fontWeight = FontWeight.Bold)
                Spacer(Modifier.height(8.dp))
                vm.shouts.takeLast(8).forEach { s ->
                    Row(Modifier.padding(vertical = 3.dp)) {
                        Text((s.displayName ?: s.username ?: "?") + ": ", fontWeight = FontWeight.Bold, style = MaterialTheme.typography.bodySmall)
                        Text(s.message, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
                if (vm.user != null) {
                    var msg by remember { mutableStateOf("") }
                    Spacer(Modifier.height(8.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        OutlinedTextField(value = msg, onValueChange = { if (it.length <= 200) msg = it }, modifier = Modifier.weight(1f), placeholder = { Text("Mesaj…") }, singleLine = true)
                        IconButton(onClick = { if (msg.isNotBlank()) { vm.shout(msg) {}; msg = "" } }) { Icon(Icons.Filled.Send, null) }
                    }
                } else Text("Mesaj için giriş yapın.", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }
        Spacer(Modifier.height(24.dp))
    }
}
