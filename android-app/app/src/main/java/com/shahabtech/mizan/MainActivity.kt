package com.shahabtech.mizan

import android.app.Activity
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.SideEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.unit.LayoutDirection
import androidx.core.view.WindowCompat
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewmodel.compose.viewModel
import com.shahabtech.mizan.data.Session
import com.shahabtech.mizan.data.SessionStore
import com.shahabtech.mizan.nav.MizanRoot
import com.shahabtech.mizan.theme.MizanAppTheme
import com.shahabtech.mizan.theme.MizanTheme
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.stateIn
import androidx.lifecycle.viewModelScope

class AppViewModel(private val store: SessionStore) : ViewModel() {
    val session: StateFlow<Session> = store.session.stateIn(viewModelScope, SharingStarted.Eagerly, Session())
    val storeRef: SessionStore get() = store
}

class AppViewModelFactory(private val store: SessionStore) : ViewModelProvider.Factory {
    @Suppress("UNCHECKED_CAST")
    override fun <T : ViewModel> create(modelClass: Class<T>): T = AppViewModel(store) as T
}

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            val context = LocalContext.current
            val store = remember { SessionStore(context.applicationContext) }
            val vm: AppViewModel = viewModel(factory = AppViewModelFactory(store))
            val session by vm.session.collectAsState()
            val systemDark = isSystemInDarkTheme()
            val dark = when (session.themeMode) {
                "dark" -> true
                "light" -> false
                else -> systemDark
            }
            val direction = if (session.language == "ar") LayoutDirection.Rtl else LayoutDirection.Ltr
            val overrides = session.colorOverrides.mapValues { Color(it.value.toInt()) }
            CompositionLocalProvider(LocalLayoutDirection provides direction) {
                MizanAppTheme(dark = dark, overrides = overrides) {
                    // Status bar and navigation bar always match the app background,
                    // never the phone's default white.
                    val palette = MizanTheme.colors
                    val view = LocalView.current
                    SideEffect {
                        val window = (view.context as Activity).window
                        window.statusBarColor = palette.background.toArgb()
                        window.navigationBarColor = palette.background.toArgb()
                        val controller = WindowCompat.getInsetsController(window, view)
                        controller.isAppearanceLightStatusBars = !dark
                        controller.isAppearanceLightNavigationBars = !dark
                    }
                    MizanRoot(vm)
                }
            }
        }
    }
}
