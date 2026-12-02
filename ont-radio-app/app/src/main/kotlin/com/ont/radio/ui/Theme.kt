package com.ont.radio.ui

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

private val Dark = darkColorScheme(
    primary = Color(0xFFE11D48),
    secondary = Color(0xFFFB7185),
    background = Color(0xFF0B0D12),
    surface = Color(0xFF151923),
    onBackground = Color(0xFFE7EAF0),
    onSurface = Color(0xFFE7EAF0),
    error = Color(0xFFEF4444),
)
private val Light = lightColorScheme(primary = Color(0xFFE11D48))

@Composable fun OntRadioTheme(content: @Composable () -> Unit) {
    MaterialTheme(colorScheme = if (isSystemInDarkTheme()) Dark else Light, content = content)
}
