package com.ont.radio

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.lifecycle.viewmodel.compose.viewModel
import com.ont.radio.ui.AdminScreen
import com.ont.radio.ui.MemberScreen
import com.ont.radio.ui.OntRadioTheme
import com.ont.radio.ui.RadioScreen

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            OntRadioTheme {
                val vm: RadioViewModel = viewModel()
                Surface(Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) { AppRoot(vm) }
            }
        }
    }
}

enum class Tab(val label: String) { RADIO("Radyo"), MEMBER("Üye Paneli"), ADMIN("Yönetim") }

@Composable fun AppRoot(vm: RadioViewModel) {
    var tab by remember { mutableStateOf(Tab.RADIO) }
    Scaffold(
        bottomBar = {
            NavigationBar {
                NavigationBarItem(selected = tab == Tab.RADIO, onClick = { tab = Tab.RADIO }, icon = { Icon(Icons.Filled.PlayArrow, null) }, label = { Text(Tab.RADIO.label) })
                NavigationBarItem(selected = tab == Tab.MEMBER, onClick = { tab = Tab.MEMBER }, icon = { Icon(Icons.Filled.Person, null) }, label = { Text(Tab.MEMBER.label) })
                if (vm.isAdmin || vm.isDj) NavigationBarItem(selected = tab == Tab.ADMIN, onClick = { tab = Tab.ADMIN }, icon = { Icon(Icons.Filled.Settings, null) }, label = { Text(Tab.ADMIN.label) })
            }
        }
    ) { padding ->
        Box(Modifier.padding(padding)) {
            when (tab) {
                Tab.RADIO -> RadioScreen(vm)
                Tab.MEMBER -> MemberScreen(vm)
                Tab.ADMIN -> AdminScreen(vm)
            }
        }
    }
}
